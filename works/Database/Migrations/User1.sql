CREATE TABLE users
(
    ID int PRIMARY KEY,
    FirstName Varchar(20) NOT NULL ,
    LastName Varchar(20) NOT NULL,
   CreatedAt date NOT NULL,
    URL_ID varchar(60) NOT NULL,
    Gender varchar(6) NOT NULL,
    Role varchar(10)NOT NULL,
    Birthdate DATE NOT NULL 
   
);