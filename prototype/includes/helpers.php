<?php
/**
 * Small helper functions used by more than one page.
 */

/**
 * Shows a database date (2026-12-16) as day/month/year (16/12/2026).
 *
 * @param string $date The date from the database
 * @return string The date for the page
 */
function showDate($date)
{
    return date("d/m/Y", strtotime($date));
}
