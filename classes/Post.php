<?php
// A post that a user wants to publish (same style as the Lab 3 person class).
require_once __DIR__ . '/../includes/functions.php';

class Post {
    public $userId;
    public $sectionId;
    public $content;
    public $videoPath;

    function __construct($userId, $sectionId, $content, $videoPath) {
        $this->userId = $userId;
        $this->sectionId = $sectionId;
        $this->content = $content;
        $this->videoPath = $videoPath;
    }

    // Save the post and return its new id
    function save($conn) {
        $sql = "INSERT INTO posts (user_id, section_id, content, video_path) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiss", $this->userId, $this->sectionId, $this->content, $this->videoPath);
        $stmt->execute();
        return $conn->insert_id;
    }

    // Save every #hashtag written in the content
    function saveHashtags($conn, $postId) {
        foreach (extractHashtags($this->content) as $tag) {
            $stmt = $conn->prepare("INSERT IGNORE INTO hashtags (tag) VALUES (?)");
            $stmt->bind_param("s", $tag);
            $stmt->execute();

            $stmt = $conn->prepare("SELECT id FROM hashtags WHERE tag = ?");
            $stmt->bind_param("s", $tag);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $hashtagId = $row['id'];

            $stmt = $conn->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $postId, $hashtagId);
            $stmt->execute();
        }
    }

    // Save the section fields (EAV). $values looks like: attributeId => value
    function saveAttributes($conn, $postId, $values) {
        foreach ($values as $attributeId => $value) {
            $stmt = $conn->prepare("INSERT INTO post_attribute_values (post_id, attribute_id, value) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $postId, $attributeId, $value);
            $stmt->execute();
        }
    }
}
