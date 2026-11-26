<?php
    session_start();

    /* check user identity, if user has not log in, return to login page (index.php) */
    if (!isset($_SESSION['user_id'])){
        header("Location: ../index.php");
        exit();
    }
    
    // include database connection from subfolder
    require_once __DIR__ . '/../includes/db.php';

?>

<!DOCTYPE html>

<html>
    <head>
        <title>Group Order Recording System</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>

    <body>

    <?php include '../includes/header.php'; ?>

    <?php include '../includes/navbar.php'; ?>

        <main class="editGroupMainContent">
            <div class="editGroupCard">
                <h2>Edit group members</h2><br>
                <h3>Group: Finance Team</h3>  </br>
                
                <form method="POST">      
                    <h4>Current Group Members:</h4>
                        <div class="groupMemberList">
                            <span>Ali</span>
                            <button class="removeBtn">Remove</button>
                        </div>
                    <br>
                    <h4>Add new member</h4><br>
                    <label><h6>Enter phone number:</h6></label>
                    <input type="tel" class="groupInput" name="member" required>
                    <button type="submit" class="createGroupBtn">Add member</button>

                    <div class="usersToAdd">
                        <h6>Users to add to group:</h6><br>
                        <span>601112345678</span>
                        <button class="removeBtn">Remove</button>
                    </div>

                    <button type="submit" class="createGroupBtn">Save changes</button>
                    <button type="submit" class="removeBtn">Delete group</button>

                </form>
            </div>
        </main>
    </body>
</html>