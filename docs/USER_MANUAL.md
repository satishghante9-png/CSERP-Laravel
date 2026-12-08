# CampusSetuERP – User Manual

For all college staff and students. Each person sees only the menus their role allows. If a menu described here is missing for you, your role does not include it. Ask the College Admin.

---

## 1. Logging in
1. Open the CampusSetuERP address in your browser (e.g. `http://127.0.0.1:8000`, or the LAN address your admin gave you).
2. Enter your **e-mail or username** and **password**, then click **Login**.
3. On your first login, or after a password reset, you must choose a **new password**: at least 8 characters, with letters and numbers.
4. After **5 wrong attempts** the login is locked for about a minute. The screen shows how many seconds to wait. Try again after that, or ask the admin to reset your password.
5. Always click your name (top right) → **Logout** when you leave the computer.

**Change your password:** click your name → **Change Password**.

**Choosing the college:** users who work for more than one college (Trust Admin, Super Admin) choose the active college from the selector at the top. All screens then show that college's data.

---

## 2. Dashboard
After login you see the dashboard for your role: today's admissions, collections, attendance, pending verifications and quick links. Click any coloured card to open the related list.

---

## 3. Admissions (Admission Officer)
Each application moves through these stages, in this order. A stage cannot be skipped.

```
Submitted → Documents verified → Eligible → Principal approved → Admitted (student created)
```

**Enter an application:** Admissions → **New Application**. Fill in the student, parent, address, previous education, course and documents, then click **Save**. Every document must be PDF, JPG or PNG and **at most 5 MB**.

**Online applications:** students can apply themselves at `/apply` (the **Apply Online** link on the login page). They receive an application number and can check their status at `/apply/status`.

**Merit list:** Admissions → **Merit Lists** → create a list for a course. Applicants are ranked by merit score (percentage), with date of birth as the tie-breaker.

**Confirm admission:** open an application with the status *Principal approved* and click **Confirm Admission**. Choose the class and admission date. The system creates the student record, with a unique admission number and student ID.

**Print:** the application page has a **Print** button.

## 4. Verification (Document Officer, Eligibility Officer, Principal)
- **Verification → Documents:** open each document, then click **Approve** or **Reject**. A reason is required when rejecting. A rejected document can be re-uploaded by the admission office.
- **Verification → Eligibility:** mark the application **Eligible** or **Not eligible**, with remarks.
- **Verification → Principal Approval:** the Principal gives the final **Approve / Reject**.
- **Verification → History** shows who decided what, and when.

## 5. Students
- **Students:** search by name, admission number, phone or class. Click a student for the full profile: personal details, parents, address, documents, enrolment, fees, attendance, results and history.
- **Edit**, **change status** (active, left, passed out…), **upload documents**, and print the **ID Card**.
- Student documents can be opened only by staff with document permission.

## 6. Attendance (Faculty, HOD)
- **Attendance → Students:** choose the class, subject and date. Every student starts as **Present**. Change individual students to **Absent**, **Late** or **Leave** (or use **All Present / All Absent**), then click **Save**.
- **Attendance → Students Report:** percentage per student for a date range. Low attendance is highlighted.
- **Attendance → Staff** (HR Manager / College Admin): daily staff attendance and the monthly report.

## 7. Examinations (Exam Officer, Faculty)
1. **Examinations → New Exam:** name, class and dates.
2. Open the exam → **Add Subject** with the maximum and passing marks.
3. **Enter Marks** for each subject (faculty can do this). Marks above the maximum are refused.
4. **Compute Results** calculates totals, percentages, grades and pass / ATKT / fail.
5. **Publish** (Exam Officer / Principal). Only then can students see their results.
6. **Results** can be downloaded as PDF or Excel. Each student has a **Marksheet** PDF.

## 8. Fees (Accountant)
- **Fee Structures:** fee heads and amounts per course and year, with optional instalments. The instalments must add up to the total. **Generate Invoices** creates invoices for every student in the course; students who already have one are skipped.
- **Collect Fees:** search for the student, choose the invoice, enter the amount and payment mode. For cheque / DD / online / card / UPI, the bank name and reference number are required. Click **Collect**. A **receipt** opens for printing. Every print is numbered ("Print #2" etc.), so reprints can be recognised.
- **Payments:** the list of all receipts. **Cancel** needs a reason and the *cancel* permission. Cancelling reverses the invoice balance and the account books.
- **Outstanding:** students with pending fees (PDF / Excel).
- **Concessions / Scholarships:** a concession reduces the amount payable. Scholarships are tracked from *applied* to *sanctioned* to *received*.

## 9. Accounts (Accountant)
- **Incomes / Expenses:** record other income or expenses with the account head, mode and reference. They are posted to the cash or bank book automatically.
- **Cash Book / Bank Book:** opening balance, receipts, payments and a running balance for any date range (PDF / Excel).
- **Daily Collection:** today's (or any day's) collection, by mode and by user.
- **Summary:** monthly income vs expense chart.

## 10. Staff & HR (HR Manager)
- **Employees:** add staff (an employee code is generated automatically), upload a photo, set the **salary structure**, and **create a login** for the staff member with a role.
- **Leaves:** staff apply for leave (full or half day). HOD, HR or Principal approve or reject it. Nobody can approve their own leave.
- **Payroll:** choose the month, then **Generate**. Check the amounts, then mark them **Paid**. Each employee can download their **salary slip** (PDF). An Excel bank sheet is available.

## 11. Library (Librarian)
- **Books:** add books with an accession number, category, author and number of copies.
- **Issue / Return:** issue by accession number to a student (admission number) or a staff member (employee code). The issue limit and loan days come from Settings. A borrower with an unpaid fine cannot borrow until it is paid.
- **Fines:** late returns create a fine automatically, per day. **Collect** or **Waive** it (waiving requires library manage permission).

## 12. Certificates
**Certificates → Issue Certificate:** enter the admission number, choose the type (Bonafide, Leaving, Character or Study certificate), check the **preview**, and click **Issue**. Every certificate gets a serial number and is stored in the register. A **Leaving Certificate** can be issued only once per student, and can mark the student as *left*.

## 13. Reports
**Reports** lists 14 reports: student register, course-wise, college-wise, admissions, attendance, exam results, library, staff, staff attendance, payroll, fee collection, daily collection, outstanding fees, and income vs expense. Choose the filters, then **View**, **PDF** or **Excel**. Financial reports are shown only to users with financial-report permission.

## 14. Notifications
The bell icon shows your messages. **Notifications → Send** (for permitted roles) sends a message to everyone, all students, all staff, one role, or one user (by e-mail address). E-mail and SMS are recorded in **Message Logs**. They are sent only when your administrator connects a mail or SMS provider.

---

## 15. Student Portal (students)
Students log in with the account created by the college and see:
- **My Profile** – personal and course details
- **My Fees** – invoices, payments and downloadable receipts
- **My Attendance** – date-wise attendance with the subject and status
- **My Results** – published results and marksheet PDF
- **My Timetable**

Students see **only their own** records.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
