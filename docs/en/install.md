# Install and upgrade

This guide is for site administrators. Version **2.0.1** was tested on Moodle 5.2.6 with PHP 8.3 and PostgreSQL 16.

<a class="install-link" href="/moodle-workshopform_justified/downloads/workshopform_justified-2.0.1.zip" download>Download ZIP · 2.0.1</a>

## Prerequisites

- Check that you run Moodle 5.2 with Workshop available. Keep the standard accumulative grading strategy installed. The Class peer reviews report is optional.
- Back up your database, files and code. Rehearse the change on a staging site.
- Use this page’s ZIP. It contains a single installable `justified/` directory.

## Install from Moodle

1. Go to **Site administration → Plugins → Install plugins**.
2. Upload `workshopform_justified-2.0.1.zip` and check that Moodle identifies `workshopform_justified`.
3. Review the validation results and finish the database upgrade. Select the new strategy in a test activity.

## Install on the server

Extract the ZIP so the manifest is at `public/mod/workshop/form/justified/version.php`. Run these commands from the Moodle root as the web service user. Choose just one installation method.

```sh
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

## Check the result

Create a test Workshop and choose **Accumulative grading with justifications**. Add a criterion and preview the form. Use a test student to check that an empty required justification prevents submission.

## Upgrade safely

Check the installed version on the plugins overview. Keep the directory name when replacing files and allow Moodle to apply upgrades. Upgrading from version 1 to 2 keeps existing criteria and required flags. New fields start empty. To roll back a database migration, restore matching code and database backups together.

[Check permissions and data](./access.md) · [Quick start](./index.md)
