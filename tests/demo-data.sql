-- Test fixture. Run only against a disposable Vexa database.
INSERT INTO users (id,username,display) VALUES (1,'vexa_demo','Vexa Demo');
INSERT INTO posts (id,user_id,section_id,title,content,visibility) VALUES
    (101,1,1,'Weekend gaming setups','What game are you playing this weekend?','public'),
    (102,1,2,'Everyday style','Which style detail do you notice first?','public'),
    (103,1,3,'Track day stories','Tell us about a car you would take to the track.','public');
INSERT INTO post_values (post_id,field_id,section_id,value) VALUES (101,1,1,'Minecraft'),(101,2,1,'PC');
