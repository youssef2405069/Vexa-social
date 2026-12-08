<?php
// ============================================================
// AI feature 2: recommendation system
// The home page only calls the two functions in this file,
// so the ML person can change what is inside without touching any page.
// ============================================================

// Returns an array of post ids to show to this user
function getRecommendedPosts($conn, $userId, $limit) {
    $ids = array();

    // 1) Results of the real ML model (the ML part writes them in the recommendations table)
    $stmt = $conn->prepare("SELECT recommendations.post_id FROM recommendations JOIN posts ON posts.id = recommendations.post_id WHERE recommendations.user_id = ? AND posts.is_hidden = 0 ORDER BY score DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $ids[] = $row['post_id'];
    }
    if (count($ids) > 0) {
        return $ids;
    }

    // 2) Simple version used until the ML model is ready:
    // popular posts from the sections where the user already liked something
    $sql = "SELECT posts.id FROM posts
            WHERE posts.is_hidden = 0 AND posts.user_id <> ?
            AND posts.id NOT IN (SELECT post_id FROM likes WHERE user_id = ?)
            AND (posts.section_id IN (SELECT liked_posts.section_id FROM likes
                                     JOIN posts AS liked_posts ON likes.post_id = liked_posts.id
                                     WHERE likes.user_id = ?)
                 OR posts.section_id IN (SELECT subcategories.section_id FROM user_interests JOIN subcategories ON subcategories.id = user_interests.subcategory_id WHERE user_interests.user_id = ?))
            ORDER BY (SELECT COUNT(*) FROM user_interests JOIN subcategories ON subcategories.id = user_interests.subcategory_id WHERE user_interests.user_id = ? AND subcategories.section_id = posts.section_id AND (LOCATE(LOWER(subcategories.name), LOWER(CONCAT(posts.title, ' ', posts.content))) > 0 OR EXISTS(SELECT 1 FROM post_attribute_values WHERE post_id = posts.id AND LOCATE(LOWER(subcategories.name), LOWER(value)) > 0))) DESC,
            (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) DESC, posts.created_at DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiiii", $userId, $userId, $userId, $userId, $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $ids[] = $row['id'];
    }
    return $ids;
}

// Returns an array of users (id, username) that this user may want to follow
function getRecommendedUsers($conn, $userId, $limit) {
    $sql = "SELECT users.id, users.username FROM users
            WHERE users.is_suspended = 0 AND users.id <> ?
            AND users.id NOT IN (SELECT followed_id FROM follows WHERE follower_id = ?)
            AND users.id IN (SELECT user_id FROM posts
                             WHERE section_id IN (SELECT liked_posts.section_id FROM likes
                                                  JOIN posts AS liked_posts ON likes.post_id = liked_posts.id
                                                  WHERE likes.user_id = ?
                                                  UNION SELECT subcategories.section_id FROM user_interests JOIN subcategories ON subcategories.id = user_interests.subcategory_id WHERE user_interests.user_id = ?))
            ORDER BY (SELECT COUNT(*) FROM follows WHERE followed_id = users.id) DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiii", $userId, $userId, $userId, $userId, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
