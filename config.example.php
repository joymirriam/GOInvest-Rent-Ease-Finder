
<?php

// Example database configuration
// Replace these values with your local database settings.

$con = mysqli_connect(
    "localhost",
    "YOUR_DATABASE_USERNAME",
    "YOUR_DATABASE_PASSWORD",
    "YOUR_DATABASE_NAME"
);

if (mysqli_connect_errno()) {
    die("Database connection failed. Please check your configuration.");
}
?>
