# Access and data

Use Workshop permissions at activity level. Test with teacher and student accounts before opening the exercise.

## Who can do what

| Task | Access to check |
| --- | --- |
| Edit criteria | `mod/workshop:editdimensions` in the activity. |
| Copy criteria | The same capability at source and destination and access to the source activity. |
| Assess work | Permission to assess and an allocation for that submission in Workshop. |

The library can append only during setup and before the first completed review. Permission to edit the form does not grant access to student work.

## What is stored

The strategy stores criteria and rules in `workshopform_justified`. Workshop stores grades and comments in assessment records. Additional responses appear in the comment alongside each question. Review free text before sharing exports.

## Back up and restore

Duplicate a test activity. Check that criteria, rules and editor files have been restored. The library copy has a narrower scope than the activity backup. Before uninstalling, identify Workshops still using this strategy and make a full backup.
