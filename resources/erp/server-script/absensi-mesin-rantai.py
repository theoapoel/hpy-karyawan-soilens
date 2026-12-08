# Absensi Mesin -> Employee Checkin + Attendance (After Submit pada Absensi).
#
# Hanya untuk Absensi bersumber "Mesin Fingerprint" (dimasukkan portal dari
# log mesin absen). Absensi dari HP tetap ditangani Client Script "Absensi-Form"
# seperti sebelumnya. Semua jam memakai time_server (= jam tap di mesin),
# bukan jam sekarang, sehingga riwayat lama tercatat pada tanggal aslinya.
#
# Satu Attendance per employee per tanggal: IN pertama membuatnya, IN/OUT
# berikutnya hanya memperbarui in_time (paling awal) / out_time (paling akhir)
# dan working_hours. Attendance yang bukan bersumber mesin (mis. dari HP) hanya
# ditautkan, tidak diubah. Bila salah satu langkah gagal, Absensi ikut batal.

if doc.get("sumber_absensi") == "Mesin Fingerprint" and doc.time_server:
    waktu = frappe.utils.get_datetime(doc.time_server)
    tanggal = waktu.date()
    emp = frappe.db.get_value("Employee", doc.employee, ["employee_name", "company"], as_dict=True)

    kolom = ["name", "in_time", "out_time", "sumber_absensi"]
    att = None

    # OUT milik hari kerja IN terakhirnya, walau jam pulang lewat tengah malam
    # (mis. masuk 07:53, pulang 01:24 esok hari).
    if doc.type == "OUT":
        masuk = frappe.get_all(
            "Employee Checkin",
            filters={
                "employee": doc.employee,
                "log_type": "IN",
                "time": ["between", [frappe.utils.add_to_date(waktu, hours=-24), waktu]],
                "attendance": ["is", "set"],
            },
            fields=["attendance"],
            order_by="time desc",
            limit_page_length=1,
        )
        if masuk:
            att = frappe.db.get_value("Attendance", {"name": masuk[0].attendance, "docstatus": 1}, kolom, as_dict=True)

    if not att:
        att = frappe.db.get_value(
            "Attendance",
            {"employee": doc.employee, "attendance_date": tanggal, "docstatus": ["!=", 2]},
            kolom,
            as_dict=True,
        )

    if not att:
        baru = frappe.get_doc({
            "doctype": "Attendance",
            "employee": doc.employee,
            "employee_name": emp.employee_name,
            "attendance_date": tanggal,
            "status": "Present",
            "company": emp.company,
            "in_time": waktu if doc.type == "IN" else None,
            "out_time": waktu if doc.type == "OUT" else None,
            "sumber_absensi": "Mesin Fingerprint",
        })
        baru.insert(ignore_permissions=True)
        baru.submit()
        nama_att = baru.name
    else:
        nama_att = att.name
        if att.sumber_absensi == "Mesin Fingerprint":
            ubah = {}
            if doc.type == "IN" and (not att.in_time or frappe.utils.get_datetime(att.in_time) > waktu):
                ubah["in_time"] = waktu
            if doc.type == "OUT" and (not att.out_time or frappe.utils.get_datetime(att.out_time) < waktu):
                ubah["out_time"] = waktu
            if ubah:
                masuk = ubah.get("in_time") or att.in_time
                pulang = ubah.get("out_time") or att.out_time
                if masuk and pulang:
                    ubah["working_hours"] = round(frappe.utils.time_diff_in_hours(pulang, masuk), 2)
                frappe.db.set_value("Attendance", nama_att, ubah)

    if not frappe.db.exists("Employee Checkin", {"abs_code": doc.name}):
        # HRMS 15 menolak Checkin baru yang langsung bertaut Attendance, jadi
        # ditautkan sesudah tersimpan (sama seperti auto attendance HRMS).
        ci = frappe.get_doc({
            "doctype": "Employee Checkin",
            "employee": doc.employee,
            "employee_name": emp.employee_name,
            "log_type": doc.type,
            "time": waktu,
            "device_id": doc.lokasi_absen or "Mesin Fingerprint",
            "skip_auto_attendance": 0,
            "abs_code": doc.name,
            "lokasi_absen": doc.lokasi_absen,
            "time_zone": doc.time_zone,
            "selfie_image": doc.selfie,
        })
        ci.insert(ignore_permissions=True)
        frappe.db.set_value("Employee Checkin", ci.name, "attendance", nama_att)
