# PE-Online API PHP Library

A PHP client library for the PE-online e-learning attendance API (v1.3).

## Installation

```bash
composer require vereniging-lvak/pe-online-api
```

## Submitting multiple attendances

Use `submitAttendancesXml()` to submit multiple attendances. Requests with the
same `orgID` are sent together; different orgIDs are sent in separate API
calls. The returned array contains one parsed response per orgID, keyed by
orgID.

```php
$requests = [
    new AttendanceRequest(
        orgID: 19,
        PECourseID: 9471,
        externalPersonId: '39054148101',
        externalModuleId: 'Module_A',
        endDate: '2008-06-09T13:08:13+02:00'
    ),
    new AttendanceRequest(
        orgID: 19,
        PECourseID: 8001,
        externalPersonId: '59059671101',
        endDate: '2008-06-08T13:08:13+02:00'
    ),
];

$result = $client->submitAttendancesXml($requests);
```

