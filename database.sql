CREATE DATABASE si_rt;
USE si_rt;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100),
    password VARCHAR(255)
);

INSERT INTO users(username,password)
VALUES('admin', MD5('admin123'));
