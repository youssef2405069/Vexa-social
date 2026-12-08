<?php
// ============================================================
// AI feature 1: chatbot
// pages/chatbot.php only calls getBotReply(), so you can replace the inside of this
// function with a real AI API later without changing the page.
// For now it is a simple rule-based bot: it looks for keywords in the message.
// ============================================================

// Returns array('text' => ..., 'url' => ...). 'url' can be empty.
function getBotReply($conn, $message) {
    $message = strtolower($message);

    // 1) The user wrote the name of a section -> send him there
    $sections = $conn->query("SELECT id, name FROM sections");
    while ($section = $sections->fetch_assoc()) {
        if (strpos($message, strtolower($section['name'])) !== false) {
            return array(
                'text' => "Here is the " . $section['name'] . " section.",
                'url' => BASE_URL . "pages/section.php?id=" . $section['id']
            );
        }
    }

    // 2) Questions about how the site works
    if (strpos($message, 'section') !== false) {
        $names = array();
        $sections = $conn->query("SELECT name FROM sections ORDER BY name");
        while ($section = $sections->fetch_assoc()) {
            $names[] = $section['name'];
        }
        return array('text' => "We have these sections: " . implode(", ", $names) . ". Type a name to open it.", 'url' => BASE_URL . "pages/home.php");
    }
    if (strpos($message, 'post') !== false || strpos($message, 'video') !== false) {
        return array('text' => "Open a section and press 'New post'. You can add hashtags, section details and a short video.", 'url' => BASE_URL . "pages/home.php");
    }
    if (strpos($message, 'follow') !== false) {
        return array('text' => "Open the profile of a user and press 'Follow' next to the section you like.", 'url' => '');
    }
    if (strpos($message, 'hashtag') !== false) {
        return array('text' => "Write #words inside your post. Click any hashtag to see all posts that use it in that section.", 'url' => '');
    }
    if (strpos($message, 'like') !== false || strpos($message, 'comment') !== false) {
        return array('text' => "Use the Like button under a post. Press 'Comments' to read or write comments.", 'url' => '');
    }
    if (strpos($message, 'recommend') !== false || strpos($message, 'suggest') !== false || strpos($message, 'discover') !== false) {
        return array('text' => "The home page shows posts and people recommended for you. Like more posts to improve them.", 'url' => BASE_URL . "pages/home.php");
    }
    if (strpos($message, 'hello') !== false || strpos($message, 'hi') === 0) {
        return array('text' => "Hello! Ask me about sections, posts, hashtags, following or recommendations.", 'url' => '');
    }

    return array('text' => "Sorry, I did not understand. Try asking about sections, posts, hashtags, following or recommendations.", 'url' => '');
}
