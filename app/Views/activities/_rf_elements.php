<?php
/**
 * The 10 official assessment elements of Appendix E (Self-Evaluation) and
 * Appendix F (Peer Review Form).
 *
 * Both official worksheets list the same 10 statements on the same 5-1 scale,
 * so the array lives here and is shared by:
 *   - app/Views/activities/_appendix_rating_form.php  (entry form: create/edit)
 *   - app/Views/activities/_rating_worksheet.php      (read-only: record page)
 */
return [
    'Personality and Confidence',
    'Relationship with students',
    'Relationship with seniors, colleagues and subordinates',
    'Willingness to accept advice, guidance and instructions',
    'Flexible and adaptable to change',
    'Leadership qualities',
    'Ability to work independently',
    'Ability to work in team',
    'Participation in university and college activities',
    'Pursuance of opportunities for personal development',
];
