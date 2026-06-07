<?php

function logActivity($conn, $userId, $activity)
{
    $activity = mysqli_real_escape_string(
        $conn,
        $activity
    );

    mysqli_query(
        $conn,
        "INSERT INTO activity_logs (
            user_id,
            activity
        )
        VALUES (
            '$userId',
            '$activity'
        )"
    );
}