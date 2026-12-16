# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

People registering for FUSIOGAS or MAYGAS training through a course QR form. This flow helps practical MAYGAS registrants select a time band or join the waitlist when all bands are full.

## Product Purpose

Collect course registrations and, for practical MAYGAS courses, confirm a time-band reservation within its available capacity.

## Capabilities and Constraints

- The QR form is the public registration entry point.
- Only courses marked as practical and MAYGAS require time-band selection.
- A confirmed registration must include a successfully reserved time band.
- When no capacity remains, record the registrant on a waitlist and notify the designated contact.
- The confirmation summary includes course date, brand, location, and time.
- Other course-registration flows remain unchanged.

## Evidence on Hand

- Public QR registration form: `curso/qr-form.php`
- Practical-course schedule and reservation functions: `admin/php/maygas.php`
- Existing brand logos and Bootstrap assets are in `img/` and `css/`.
