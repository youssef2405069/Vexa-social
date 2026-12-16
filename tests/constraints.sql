DELIMITER //
CREATE PROCEDURE check_eav()
BEGIN
    DECLARE blocked BOOLEAN DEFAULT FALSE;
    DECLARE candidate INT;
    INSERT INTO posts(user_id, section_id, title, content) VALUES (1, 1, 'Constraint test', 'Temporary');
    SET candidate = LAST_INSERT_ID();
    BEGIN
        DECLARE CONTINUE HANDLER FOR 1452 SET blocked = TRUE;
        INSERT INTO post_values(post_id, section_id, field_id, value) VALUES (candidate, 1, 4, 'Wrong community');
    END;
    IF NOT blocked THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cross-community field was accepted';
    END IF;
    INSERT INTO post_values(post_id, section_id, field_id, value) VALUES (candidate, 1, 1, 'Valid community field');
    DELETE FROM posts WHERE id = candidate;
    IF EXISTS (SELECT 1 FROM post_values WHERE post_id = candidate) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Post values survived deletion';
    END IF;
    SELECT 'PASS MySQL foreign-key rejection and deletion cascade' AS result;
END//
DELIMITER ;
CALL check_eav();
DROP PROCEDURE check_eav;
