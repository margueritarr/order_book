<?php

    //set local time for orders close time
    date_default_timezone_set('Asia/Kuala_Lumpur');
    $conn->query("SET time_zone = '+8:00'");

    // update order_status with closed after order_close time is over
    $conn->query("UPDATE orders 
                    SET order_status = 'Closed' 
                    WHERE order_status = 'Active' 
                    AND order_close <= NOW()");


    // standard reformat for phone numbers 
    function normalizePhone($rawPhone) {
     
        //remove dashes and spaces
        $cleaned = preg_replace('/[\s\-]/', '', trim($rawPhone));

        // check format, reject if contains invalid characters
        if (preg_match('/^01[0-9]{8,9}$/', $cleaned)) {
            $cleaned = '6' . $cleaned;
        }

        return preg_match('/^601[0-9]{8,9}$/', $cleaned) ? $cleaned : false;
    }

    // check valid/invalid phone numbers
    function parsePhoneList($csv) {
        $valid = []; $invalid = [];
        foreach (explode(',', $csv) as $raw) {
            if (trim($raw) === '') continue;
            $p = normalizePhone($raw);
            if ($p === false) { $invalid[] = trim($raw); } else { $valid[$p] = $p; }
        }
        return [array_values($valid), $invalid];
    }


    // only allow authorised users to access page
    function getOrderIfAllowed($conn, $order_id, $user_id) {
        $order_id = (int)$order_id;
        $user_id  = (int)$user_id;

        if ($order_id <= 0 || $user_id <= 0) {
            return null;
        }

        $sql = "
            SELECT DISTINCT o.*,
                g.group_name,
                u.user_name
            FROM orders o
            LEFT JOIN groups g
                ON o.group_id = g.group_id
            LEFT JOIN user u
                ON o.order_owner = u.user_id
            LEFT JOIN user_order uo
                ON o.order_id = uo.order_id
            WHERE o.order_id = ?
            AND o.order_status IN ('Active','Closed') 
            AND (o.order_owner = ? OR uo.order_user = ?)
            LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $order_id, $user_id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    // establish user_order for all participants - from group and individual/additional members
    function addParticipantToOrder($conn, $order_id, $participant_id,  $group_id = null) {
        $checkParticipant = $conn->prepare("SELECT 1 
                                                FROM user_order 
                                                WHERE order_id = ? 
                                                    AND order_user = ?");
        $checkParticipant->bind_param("ii", $order_id, $participant_id);
        $checkParticipant->execute();

        if ($checkParticipant->get_result()->num_rows === 0 ) {
            if ($group_id !== null) {
                $insertParticipantStmt =  $conn->prepare("INSERT INTO user_order (order_id,order_user, added_via_group_id)
                                                                                VALUES (?,?,?)");
                $insertParticipantStmt->bind_param("iii",$order_id, $participant_id, $group_id);
            
            } else {
                $insertParticipantStmt = $conn->prepare("INSERT INTO user_order (order_id, order_user, added_via_group_id) VALUES (?, ?, NULL)");
                $insertParticipantStmt->bind_param("ii", $order_id, $participant_id);
            }
        $insertParticipantStmt->execute();
        }
        
        
    }

    // check participant list
    function isOrderParticipant($conn, $order_id, $user_id) {
        $stmt = $conn->prepare("SELECT 1 FROM user_order WHERE order_id = ? AND order_user = ? LIMIT 1");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // restrict characters in input
    function textLength($text) {
        return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : preg_match_all('/./us', $text);
    }

    // restrict user's group selection
    function userCanUseGroup($conn, $group_id, $user_id) {
        $stmt = $conn->prepare("SELECT 1 FROM groups g
                                LEFT JOIN group_members gm ON g.group_id = gm.group_id
                                WHERE g.group_id = ? AND g.group_status = 'Active'
                                AND (g.created_by = ? OR gm.user_id = ?) LIMIT 1");
        $stmt->bind_param("iii", $group_id, $user_id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // add every member of a group to an order and skip duplicates
    function addGroupMembersToOrder($conn, $order_id, $group_id) {
        $stmt = $conn->prepare("SELECT user_id FROM group_members WHERE group_id = ?");
        $stmt->bind_param("i", $group_id);
        $stmt->execute();
        $members = $stmt->get_result();

        while ($m = $members->fetch_assoc()) {
            addParticipantToOrder($conn, $order_id, (int)$m['user_id'], (int)$group_id);
        }
    }

    // restrict user's option selection
    function optionBelongsToOrder($conn, $option_id, $order_id) {
        $stmt = $conn->prepare("SELECT 1 FROM order_options WHERE option_id = ? AND order_id = ? LIMIT 1");
        $stmt->bind_param("ii", $option_id, $order_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
?>