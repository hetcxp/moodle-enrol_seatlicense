# Moodle Seat License Enrolment Plugin (`enrol_seatlicense`)

Seat-based enrolment plugin for **Moodle 4.5 LTS and 5.0+** supporting user and cohort license bindings, explicit learner confirmation per course, standard and reusable license lifecycles, and non-destructive expiration handling.

## Requirements

- Moodle **4.5 LTS** (`2024100700`) or **5.0**
- PHP **8.3+**

## Installation

Place the contents of this repository in your Moodle installation under:

```text
enrol/seatlicense
```

Then visit **Site administration → Notifications** (or run `php admin/cli/upgrade.php`) to install the database schema, capabilities, external services, and scheduled tasks (`\enrol_seatlicense\task\sync_expirations_task`), and enable **Seat License** under **Site administration → Plugins → Enrolments → Manage enrol plugins**.

## Integrations (Optional)

- **`tool_management_console`**: Consumes `enrol_seatlicense` external web services (`db/services.php`) for administrative license CRUD, bindings, and reporting.
- **`block_seatlicense`**: Companion dashboard block for learner self-service seat activation and manager license visibility.

## License

Licensed under the [GNU GPL v3 or later](https://www.gnu.org/copyleft/gpl.html).
