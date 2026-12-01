# Rapha Healthcare 🏥
### Building a Healthcare Management System: The Journey, The Challenges and The Lessons

**Developer:** Aminkey47  
**Repository:** [github.com/Aminkey47/-rapha-healthcare](https://github.com/Aminkey47/-rapha-healthcare)  
**Technology:** PHP, MySQL, HTML, CSS and JavaScript

---

## 1. The Beginning

Rapha Healthcare started as a full-stack web development project with a fairly straightforward objective: build a healthcare management system that could bring together patients, doctors and administrators in one platform.

But building a system like this is different from simply creating a collection of web pages.

A healthcare platform needs to manage different users, different permissions, appointments, patient information, medical records, prescriptions and payments. These features have to work together rather than exist as isolated pages.

The goal was to create a functional system where each user could access the features relevant to their role.

As development progressed, the project became much more than an exercise in writing PHP and SQL. It became an opportunity to understand how different parts of a real application connect, how to troubleshoot problems and how to keep moving when something refuses to work.

## 2. What We Built

Rapha Healthcare is a web-based healthcare management system with three main user areas.

### Patient portal

Patients can:
- Register and log in.
- Access their dashboard.
- Book appointments.
- View their appointments.
- Access medical records.
- View prescriptions.
- Access their payment history.
- Manage their profile.

### Doctor portal

Doctors can:
- Access their dashboard.
- View assigned appointments.
- View their patients.
- Access individual patient information.
- View medical records.
- Manage prescriptions.
- Manage their profile.

One feature worth remembering was the individual patient view.

While reviewing the doctor dashboard, we realised that although the patient list existed, there was still a missing piece: doctors needed to be able to open an individual patient's information.

We revisited the patients page, identified the existing patient-view link and implemented the missing `patient-view.php` page.

We also included a check to ensure that a doctor could only access patients associated with their appointments.

It was a reminder that having a link on a dashboard does not mean the functionality behind it has been completed.

### Administrator portal

The administrator has access to management features including:
- Managing doctors.
- Managing patients.
- Managing medical services.
- Monitoring appointments.
- Managing payments.
- Viewing system statistics.

The administrator area brings together the operational side of the platform.

## 3. Payment Integration: One of the Biggest Milestones

One of the most interesting parts of this project was integrating real payment gateways into the application.

We worked with two payment providers:

**M-Pesa – Safaricom Daraja API**

The objective was to allow patients to make payments using M-Pesa.

**Paystack**

We also integrated Paystack to support online payments through another payment provider.

Getting these integrations working required more than adding payment buttons.

We had to deal with API credentials, environment configuration, payment requests, callbacks, return URLs and payment status updates.

### The ngrok challenge

One particularly important part of the process was testing payment callbacks.

The application was running locally through XAMPP, but external payment services needed a way to communicate with our local application.

We used ngrok to expose the local application through a public HTTPS address.

This allowed us to configure callback and webhook URLs that could reach the local development environment.

We also encountered a confusing situation with the Paystack webhook endpoint.

Opening the webhook URL directly in a browser returned a `405 Method Not Allowed` response.

At first, that could look like a broken endpoint. However, the webhook was designed to receive POST requests, whereas opening a URL in a browser normally sends a GET request.

Understanding the difference helped us distinguish expected behaviour from an actual integration failure.

Eventually, we successfully tested both M-Pesa and Paystack payments, verified successful payment status updates and confirmed that email notifications were working.

That was one of the most satisfying milestones of the project.

## 4. The Problems We Faced

This project was not a smooth sequence of successful commands. Some of the most useful lessons came from the things that went wrong.

### Database and application configuration

Working with PHP and MySQL required us to keep the application configuration consistent.

The application depended on database credentials, environment variables and the correct connection between PHP and MySQL.

We had to pay attention to the difference between configuration examples and actual environment secrets.

We used `.env` for private configuration and `.env.example` to document the variables required to run the application.

### Payment callbacks and webhooks

Payment integrations introduced a different kind of debugging.

A payment could involve several stages: initiating a request, receiving a response, returning the customer to the application and updating the payment status.

We had to understand that a successful browser redirect and a successful server-to-server webhook are not the same thing.

The ngrok tunnel also became an important part of local testing.

### Missing functionality

The doctor patient-view feature taught us to review the actual user journey rather than simply assume that every dashboard feature was complete.

We discovered that a patient list without a working individual patient view left an incomplete workflow.

We went back, implemented the missing page and tested it.

### Git and GitHub: The hashing problem

Perhaps the most confusing technical problem happened when we were preparing to publish the project on GitHub.

We had already committed 72 files locally. However, the first push failed with:

`fatal: the receiving end does not support this repository's hash algorithm`

Initially, we suspected a repository configuration problem.

We checked the local Git object format and discovered that it was using SHA-1.

The important breakthrough came when we enabled Git tracing and examined the communication with GitHub.

The trace revealed:

`object-format=sha256`

Our local repository used SHA-1 while the GitHub repository used SHA-256.

That was the actual mismatch.

We preserved the original Git repository by renaming its `.git` directory to `.git-sha1-backup`, then initialised a new repository using SHA-256.

The push eventually succeeded.

However, we made another mistake: the backup directory was inside the project folder, so `git add .` included it in the new repository.

We caught this by looking at the GitHub file browser.

The solution was to remove the backup directory from Git tracking using `git rm --cached`, add it to `.gitignore` and push a cleanup commit.

This experience taught us something important: Git does not automatically know which folders are development artefacts and which folders belong in a project. We have to configure that ourselves.

It also reinforced the importance of reading terminal output instead of repeatedly executing commands without understanding the error.

## 5. How We Approached Development

The development process was iterative.

We did not build the entire application in one attempt and expect everything to work.

Instead, we worked through individual components, tested them and returned to fix issues as they appeared.

The process broadly followed these stages:

1. **Project setup:** Established the PHP project structure and configured the local XAMPP environment.

2. **Database and configuration:** Connected the application to MySQL and organised application configuration and environment variables.

3. **Authentication and access control:** Developed the authentication system and separated access according to user roles.

4. **User dashboards:** Developed the patient, doctor and administrator interfaces.

5. **Core healthcare functionality:** Worked on appointments, patient information, medical records, prescriptions and administrative management.

6. **Payment integration:** Integrated M-Pesa and Paystack and worked through the callback and webhook configuration.

7. **Testing and debugging:** Tested functionality, identified missing features and corrected problems.

8. **Version control:** Initialised Git, staged the project, committed the work and published the repository to GitHub.

This process was not perfectly linear. Sometimes a feature exposed a problem in another part of the application, and we had to return to an earlier component.

That is part of software development.

## 6. Security and Configuration

Because Rapha Healthcare handles user accounts, patient information and payments, security and configuration were important considerations.

The project includes:
- User authentication.
- Role-based access control.
- CSRF protection.
- Session management.
- Input validation.
- Environment-based configuration.
- Separation of application code and private credentials.

We also configured Git to exclude `.env`, Composer's `vendor` directory, application logs and temporary backup files.

The actual environment file contains sensitive configuration and should not be published publicly.

## 7. What This Project Taught Me

Looking back, some of the biggest lessons were not about PHP syntax.

**First, building a feature is not the same as completing a workflow.**

A button, a link or a dashboard card is only useful when the functionality behind it works.

**Second, integration is a different challenge from implementation.**

Getting PHP to communicate with an external payment service introduced concepts such as callbacks, webhooks, HTTP methods, API credentials and public endpoints.

**Third, debugging requires evidence.**

The Git hashing problem was not solved by guessing. It was solved when we inspected the Git trace and found the actual `object-format=sha256` response from GitHub.

**Fourth, configuration matters.**

A working application depends on more than source code. It also needs the correct environment variables, database configuration, dependencies and external service credentials.

**Finally, mistakes are part of the process.**

We made mistakes with Git, had confusing responses from endpoints and discovered incomplete functionality along the way. What mattered was learning how to investigate the problem, understand it and correct it without unnecessarily destroying working components.

## 8. Current Project Structure

The application is organised into several main areas:

```text
rapha-healthcare/
│
├── config/
│   └── Application configuration
│
├── includes/
│   └── Shared application logic,
│       authentication and integrations
│
├── public/
│   ├── admin/
│   ├── auth/
│   ├── doctor/
│   ├── patient/
│   ├── payment/
│   └── Application entry pages
│
├── composer.json
├── composer.lock
├── .env.example
└── .gitignore
```

## 9. Final Reflection

Rapha Healthcare is a reminder that software development is not simply about making things look good on a screen.

It is about understanding how different components communicate, how information moves through a system, how permissions are enforced and how an application behaves when something goes wrong.

There were moments when a single error message could send us in the wrong direction. There were moments when something that looked broken turned out to be expected behaviour. There were also moments when we had to return to work we thought was already finished.

But we kept investigating, testing and improving.

The payment integrations eventually worked. The missing patient-view functionality was completed. The application was committed and successfully pushed to GitHub.

And perhaps the most important thing is that I now have a better understanding of what happens behind a functioning web application.

This project is not just a collection of PHP files. It is a record of learning how to build, integrate, debug, secure and manage a full-stack application.

**There is still room to improve Rapha Healthcare, but this is a milestone worth documenting.**

*Built through experimentation, problem-solving and persistence.*

— Aminkey47
