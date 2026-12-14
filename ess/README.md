# Hinoba-an employee portal

## Upgrade an existing installation

1. Back up the HRIS database and site files, including local database settings. Confirm the application host, database name, PHP version (8.0 or later) and installed PDO MySQL and Fileinfo extensions.
2. Keep the site in maintenance during the update. The main HRIS connection now lives in `ess/connection.php`. Preserve site-specific connection settings there and check `payroll/dbcon.php` separately. Keep local credentials out of Git.
3. Select the correct HRIS database and apply `ess/schema.sql` before enabling sign-in. It creates seven tables if absent. Compare the existing leave, overtime and travel schema with `sync_moh_db.sql` and apply missing changes as appropriate. That script explicitly selects `moh_bio`.
4. Verify that `useraccount.password` can store 255 characters. Check for existing legacy User accounts and plan their transition before cutover. The new employee sign-in uses `ess_accounts`. Staff passwords upgrade on successful login, so retain compatible sign-in handlers during rollback.
5. Check admin and payroll access, employee activation and the attendance summary. Compare a known workday with its original punches and confirm that published payslips go only to their owners before reopening the site.

## Set up employee access

1. Confirm the seven employee tables are available and the intended HR reviewers have active personnel records.
2. Sign in as Admin and select **Personnel → Request review → Employee access**. Search for a person and expand the result. Verify the employee’s identity, issue a single code, and hand the printed slip directly to them. Codes expire after 48 hours. A reset invalidates the existing password, code and sessions immediately. Bulk issuance selects up to 30 people without accounts or invitations. Use individual issuance for an expired invitation.
3. The employee follows the setup link on the existing sign-in screen, enters the HR ID, surname and code, and chooses credentials. Email is optional. Employees sign in on the same page as staff. Admin and staff accounts retain the HRIS dashboard. Authorized reviewers open Personnel → Request review. Only activated employee accounts open the personal dashboard. Employee sessions do not grant the administrative session ID.
4. Suspension invalidates outstanding codes and sessions. Reactivation allows a fresh sign-in with an existing password. HRIS separation makes the personnel record ineligible for employee access. Verify legacy staff permissions separately when a staff member leaves.

## Reviewing and posting

Only grant **HR review** to authorized HRIS staff. This role exposes submitted applications, evidence and released files. Administrators control invitations, routing and audit history. Configure office heads in the existing department records. Under **Approval routing**, choose department endorsement, HR validation and a final approver by request type. The default final approver is an administrator. Ensure there is a different authorized reviewer for an administrator's own applications.

A missing, inactive or self-assigned head skips endorsement on submission. If the current head becomes unavailable while a request waits, HR can handle the step. Final approvals without an available independent assignee go to an administrator. The requester cannot act on their own review. Current assignments apply to open stages. Step choices are captured on submission or resubmission.

Use **Request review** in HRIS or **For my approval** as an employee approver. Return and disapproval require a reason. Employees can revise returned requests or cancel before approval. Approving overtime requires hours within the submitted interval. An end time earlier than the start means the next day.

**Approved** records a decision. **Start processing** opens the HR posting step. Use the linked existing module to post once, check the details, then select or enter the corresponding record ID and confirm completion. The portal does not automatically deduct leave, change attendance, or pay overtime.

| Request | Evidence for completion |
| --- | --- |
| Leave | Matching approved application and linked employee leave card, matching type, inclusive dates and days |
| DTR correction | Matching employee punch, date, flow and time. The submitted snapshot retains the original displayed punch |
| Travel | Matching travel log, destination and dates. Check purpose and times manually |
| Overtime | Matching approved employee overtime record and date. Check authorized hours manually |
| Document | A file released to the employee since the request was created. Confirm its contents manually |
| Profile change | HR manually verifies the update and records a note visible to the employee |

Records posted directly in HRIS remain visible in their respective employee views. The request timeline changes when an authorized reviewer acts in the portal. An HR reversal after completion requires reconciliation. The portal does not reverse completed transactions.

## Phone use and rollout checks

- Use the bottom navigation for home, DTR, leave, requests and profile. The top menu opens records, updates and authorized review pages. Use the browser’s print or save PDF action for Form 48 and approved CS Form 6.
- The HRIS host must be reachable from the phone. A phone’s localhost points to the phone. Use a protected HTTPS host for staff access. The web manifest provides home screen metadata. Data requires an online session. Notifications appear inside the portal.
- Late and undertime are schedule estimates for regular shifts. Form 48 is the reference calculation. Check overnight and health-office records against HR’s preview. Verify that employee tags and biometric mappings remain unique before onboarding.
- Files are stored in the database. Only explicitly released payroll or 201 files appear under My records. The file limit is 1.9 MB for PDF, JPEG or PNG. Include uploads in backups, retention and malware screening procedures.
- Confirm department assignments, staff privileges and printed forms before expanding access.

## Attendance and employee updates

The admin overview refreshes every two minutes while visible. Open **Review DTR** or **Log validation → Review exceptions** to filter by date, department, employee or issue. Department summaries use the currently active personnel roster, including when viewing older dates. The latest punch day helps identify gaps in imports. It cannot establish whether an office synchronized successfully. An empty day on a stale feed needs reconciliation before an absence decision.

Review notes and reopening decisions are stored in the audit history. The review applies to the specific punches, schedule and issue set shown. Correct the official record through the existing daily log editor. Review does not finalize payroll. The long-shift flags are review prompts above 14 hours for a regular shift and 24 hours for shifting personnel. A regular shift ending more than one hour late without approved overtime prompts review.

On a phone, select **My DTR** and tap a calendar day. The leave planner estimates vacation and sick credits using posted balances. The HR inbox is available to employees and authorized HR reviewers. The employee records page displays an itemized statement only after an administrator releases a paid entry from a completed payroll under **Employee access**. Withdrawal hides it. Uploaded payslip files remain managed separately.

## Attendance verification

Compare a known punch with the original record and check an overnight shift against Form 48. Confirm the last import date on the HRIS server before interpreting missing punches.
