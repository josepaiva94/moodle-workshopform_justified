# Reuse and import

Reuse an assessment form across courses or prepare it in a spreadsheet. Importing **appends** criteria to the existing form.

## Copy from another Workshop

1. Save before leaving the editor. During setup, open the assessment form library.
2. Select a visible Workshop where you can also edit the form.
3. Preview marks, weights, rules and questions. Confirm once, then reopen the destination form.

The copy includes plain text and rules. Attachments and rich formatting are omitted. Import closes after the first completed assessment.

## Import CSV or Excel

[Download the three-criterion CSV example](/example.csv). Use UTF-8 for CSV. In XLSX, use the first worksheet. The limit is 1 MiB and 100 criteria.

| Column | Contents |
| --- | --- |
| `description` | Criterion text. |
| `grade` | Maximum, 0 for comments or negative ID of a scale available at the destination. |
| `weight` | A valid Workshop weight. |
| `required` | 1 for compulsory or 0 to apply a condition. |
| `condition` | `never`, `below` or `above`. Use `never` when permanently required. |
| `threshold` | Boundary value for the condition. |
| `minwords` | Integer between 0 and 9999. |
| `guidance` | Guiding question. |
| `questions`, `levels` | One question or level per line in the same cell. |

Keep column names and order. Quote CSV cells containing commas or line breaks. Review the preview after uploading, then confirm.

## Reuse the result

Export the current form as CSV from the library. Keep a copy before changing levels or weights. When moving sites, check destination scale IDs.
