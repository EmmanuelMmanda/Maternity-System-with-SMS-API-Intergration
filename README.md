# Maternity Care

A patient requests a clinic visit. The care team reviews the request, agrees on a time and saves a confirmation the patient can find in **Messages**. SMS is optional and off by default.

[Run locally](docs/local-setup.md) · [Follow the visit](#from-request-to-confirmation) · [Review the checks](#what-was-tested)

## From request to confirmation

<table>
<tr>
<th width="33%">1. Request a visit</th>
<th width="33%">2. Review the request</th>
<th width="33%">3. Check the time</th>
</tr>
<tr>
<td valign="top"><img src="docs/screens/request.png" width="100%" alt="Patient choosing an antenatal visit, preferred date and reason"></td>
<td valign="top"><img src="docs/screens/review.png" width="100%" alt="Care team reviewing a pending request and setting the appointment time"></td>
<td valign="top"><img src="docs/screens/confirmation.png" width="100%" alt="The patient's in-app message showing a confirmed visit at 09:30"></td>
</tr>
</table>

These are browser captures of the PHP application using fictional records. The patient can cancel a pending request. Once a care team member approves it, a second decision cannot overwrite the first.

### At the clinic

On a larger screen, the request and the selected patient’s details sit side by side. The team can check the most recent record without leaving the appointment.

![Desktop visit review showing the date and time form beside the selected patient](docs/screens/clinic.png)

| Role | Start here | Main tasks |
| --- | --- | --- |
| Patient | [Sign in](index.php) or [create an account](register.php) | Request a visit, check its status, read messages and view personal records. |
| Care team | [Staff sign-in](admin.php) | Filter visits, approve or decline a request, add care and child records, send reminders and open reports. |

The links above open source files. To use the application, follow the [local setup guide](docs/local-setup.md).

## What was tested

The same 19 browser checks ran against isolated MariaDB 11.8.9 and SQLite fixtures with PHP 8.4.28. They covered both roles, registration, request replay, cancellation, conflicting decisions, confirmation links, patient isolation, records, report tables, status filters and sign-out. The responsive review covered 360, 390, 768 and 1440 CSS pixels in Chromium.

Use fictional data only. These checks do not validate a clinical installation, an existing database, real SMS delivery or the optional TCPDF integration.

<details>
<summary>Original sign-in design</summary>

The original sign-in artwork is preserved here for comparison.

![Original patient sign-in screen over a beach photograph](maternalsgit.PNG)

</details>
