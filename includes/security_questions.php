<?php
/**
 * Security questions offered when an account is created.
 *
 * Registration, the administrator's seller form, and password recovery all
 * read this one list so the questions shown on the forgot-password page always
 * come from the same set an account could have chosen at registration.
 */

function security_questions()
{
    return [
        "What is your mother's maiden name?",
        "What was the name of your first pet?",
        "What is the name of your elementary school?",
        "What city were you born in?",
        "What is your favorite book?",
        "What is your favorite food?",
        "What was your childhood nickname?",
        "What is the name of your best friend in high school?",
    ];
}
