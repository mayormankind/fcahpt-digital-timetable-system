# FCAHPT Digital Timetable System

A digital timetable system for FCAH&PT. It replaces a paper timetable with a live view students can check by department and level.

## What it does

Students pick a department and a level, then see the class in session and the courses coming up next for that day. They can also view the full weekly timetable for their department and level and print it.

Admins log in to manage the timetable. They can add and delete courses, generate the weekly timetable, start a new semester and send notices to a department and level.

## Who it is for

Students and staff at FCAH&PT who need to know what class is on, where it holds and when it ends, without checking a notice board.

Departments covered in the app:

- Computer Science
- Statistics
- Animal Health and Production Technology
- Veterinary Laboratory Technology
- Science Laboratory Technology
- Fisheries Technology
- Animal Health (HND)
- Animal Production (HND)
- Agricultural Extension and Management (HND)

Levels covered: ND1, ND2, HND1 and HND2.

## Tech stack

- PHP
- MySQL with MySQLi
- HTML
- CSS
- JavaScript
- Font Awesome for icons

## Project structure

All of the app code lives in the `testing/` folder. The root only holds this README.

- `testing/index.php` - student home page with the department and level picker and a live clock
- `testing/individual.php` - what is on now and what is next for the selected department and level
- `testing/preview.php` - full weekly timetable with a print option
- `testing/admin.php` - admin view of all courses with add and delete actions
- `testing/adminlogin.php` - admin login
- `testing/notification.php` - send a notice to a department and level
- `testing/conn/` - database connection and form handling
- `testing/css/` - stylesheets
- `testing/javascript/` - live clock and form scripts
- `testing/img/` - images

## How to run it locally

1. Serve the `testing/` folder with PHP and MySQL, for example with XAMPP.
2. Create a MySQL database named `time_table`.
3. Create a `courses` table with these fields: course_code, course_title, dept, level, day, venue, start and end.
4. Update the database connection in `testing/conn/connection.php` if your MySQL login is different from the local default used in the code.
5. Open `testing/index.php` in a browser.

There is no SQL setup file in this repo, so the database and table need to be created by hand from the fields above.

## Status

This was my final year project for my Ordinary National Diploma (OND) in Computer Science in 2020. It is kept here as it was built, with the app code in `testing/`.
