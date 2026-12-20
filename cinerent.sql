-- CineRent database (COSC6050 HW02). Import via phpMyAdmin or:
--   mysql -u root < cinerent.sql
-- Seed logins: admin@gmail.com / admin123  |  john@gmail.com / member123

CREATE DATABASE IF NOT EXISTS cinerent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinerent;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS RentalDetails, Rentals, CartItems, Films, Genres, Users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Users (
  id          INT(10) AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(20) NOT NULL UNIQUE,
  email       VARCHAR(100) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  gender      VARCHAR(10) NOT NULL,
  dateOfBirth DATE NOT NULL,
  role        VARCHAR(10) NOT NULL DEFAULT 'member',
  createdAt   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Genres (
  id   INT(10) AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE Films (
  id          INT(10) AUTO_INCREMENT PRIMARY KEY,
  genreId     INT(10) NOT NULL,
  title       VARCHAR(50) NOT NULL,
  description VARCHAR(300) NOT NULL,
  director    VARCHAR(50) NOT NULL,
  releaseYear INT(10) NOT NULL,
  stock       INT(10) NOT NULL DEFAULT 0,
  image       VARCHAR(255) NULL,
  FOREIGN KEY (genreId) REFERENCES Genres(id) ON DELETE RESTRICT
);

CREATE TABLE CartItems (
  filmId    INT(10) NOT NULL,
  userId    INT(10) NOT NULL,
  addedDate DATE NOT NULL,
  PRIMARY KEY (filmId, userId),
  FOREIGN KEY (filmId) REFERENCES Films(id) ON DELETE CASCADE,
  FOREIGN KEY (userId) REFERENCES Users(id) ON DELETE CASCADE
);

CREATE TABLE Rentals (
  id         INT(10) AUTO_INCREMENT PRIMARY KEY,
  userId     INT(10) NOT NULL,
  borrowDate DATE NOT NULL,
  dueDate    DATE NOT NULL,
  returnDate DATE NULL,
  status     VARCHAR(15) NOT NULL DEFAULT 'Active',
  createdAt  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (userId) REFERENCES Users(id) ON DELETE CASCADE
);

CREATE TABLE RentalDetails (
  rentalId INT(10) NOT NULL,
  filmId   INT(10) NOT NULL,
  PRIMARY KEY (rentalId, filmId),
  FOREIGN KEY (rentalId) REFERENCES Rentals(id) ON DELETE CASCADE,
  FOREIGN KEY (filmId)   REFERENCES Films(id)   ON DELETE CASCADE
);

-- ---------- Seed data (from the screenshots) ----------

INSERT INTO Users (id, username, email, password, gender, dateOfBirth, role, createdAt) VALUES
(1, 'admin',      'admin@gmail.com', '$2y$10$SEuhWWn9xf/vXsVmUQxoNOXNM8JFeFCR1d.8YamqyVh2.Qo1f2Sle', 'Male',   '1990-01-15', 'admin',  '2026-04-20 09:00:00'),
(2, 'john_doe',   'john@gmail.com',  '$2y$10$cmsxKH0o4hQcCcZJIkLha.AFhmw22opLjjoXTYArSkKyiOpMoSpVi', 'Male',   '1995-06-20', 'member', '2026-04-20 09:05:00'),
(3, 'jane_smith', 'jane@gmail.com',  '$2y$10$cmsxKH0o4hQcCcZJIkLha.AFhmw22opLjjoXTYArSkKyiOpMoSpVi', 'Female', '1998-03-10', 'member', '2026-04-20 09:10:00'),
(4, 'alex_wong',  'alex@gmail.com',  '$2y$10$cmsxKH0o4hQcCcZJIkLha.AFhmw22opLjjoXTYArSkKyiOpMoSpVi', 'Male',   '2000-11-05', 'member', '2026-04-20 09:15:00');

INSERT INTO Genres (id, name) VALUES
(1, 'Action'), (2, 'Drama'), (3, 'Comedy'), (4, 'Sci-Fi'),
(5, 'Horror'), (6, 'Romance'), (7, 'Thriller'), (8, 'Animation');

INSERT INTO Films (id, genreId, title, description, director, releaseYear, stock) VALUES
(1,  2, 'Forrest Gump', 'A kind-hearted man from Alabama witnesses and influences several defining moments of American history.', 'Robert Zemeckis', 1994, 6),
(2,  5, 'Get Out', 'A young Black man uneasily meets his white girlfriend''s family, and discovers a disturbing secret behind their polite manners.', 'Jordan Peele', 2017, 3),
(3,  5, 'Hereditary', 'After a family matriarch dies, her grieving relatives begin to uncover disturbing secrets about their ancestry.', 'Ari Aster', 2018, 2),
(4,  3, 'Home Alone', 'An 8-year-old boy is left behind while his family flies to France for vacation.', 'Chris Columbus', 1990, 4),
(5,  4, 'Inception', 'A thief who steals corporate secrets through dream-sharing technology is given a chance at redemption.', 'Christopher Nolan', 2010, 3),
(6,  4, 'Interstellar', 'A team of explorers travels through a wormhole in space in an attempt to save humanity.', 'Christopher Nolan', 2014, 4),
(7,  6, 'La La Land', 'A jazz pianist and an aspiring actress fall in love while chasing their dreams in Los Angeles.', 'Damien Chazelle', 2016, 4),
(8,  1, 'Mad Max: Fury Road', 'In a post-apocalyptic wasteland, a drifter and a rebel imperator flee across the desert in a war rig.', 'George Miller', 2015, 4),
(9,  2, 'Parasite', 'A poor family schemes to become employed by a wealthy household, with unexpected and dark consequences.', 'Bong Joon-ho', 2019, 5),
(10, 7, 'Pulp Fiction', 'The lives of two hitmen, a boxer, and a gangster''s wife intertwine in four tales of violence and redemption.', 'Quentin Tarantino', 1994, 2),
(11, 8, 'Spirited Away', 'A young girl wanders into a world of spirits and must work in a bathhouse to save her parents.', 'Hayao Miyazaki', 2001, 6),
(13, 1, 'The Avengers', 'Earth''s mightiest heroes must come together to stop a powerful enemy from enslaving humanity.', 'Joss Whedon', 2012, 7),
(14, 1, 'The Dark Knight', 'Batman raises the stakes in his war on crime as he faces the Joker, a criminal mastermind.', 'Christopher Nolan', 2008, 5),
(15, 3, 'The Grand Budapest Hotel', 'A legendary concierge and his young lobby boy become embroiled in the theft of a priceless painting.', 'Wes Anderson', 2014, 2),
(16, 6, 'The Notebook', 'An older man reads aloud a love story to a woman with dementia, recounting a summer romance from long ago.', 'Nick Cassavetes', 2004, 4),
(17, 2, 'The Shawshank Redemption', 'Two imprisoned men bond over a number of years, finding solace and eventual redemption through acts of decency.', 'Frank Darabont', 1994, 4),
(18, 7, 'The Silence of the Lambs', 'A young FBI cadet seeks the help of an imprisoned cannibal to catch another serial killer.', 'Jonathan Demme', 1991, 3),
(19, 8, 'Toy Story', 'A cowboy doll feels threatened when a new spaceman action figure becomes the favorite toy in the room.', 'John Lasseter', 1995, 6);

-- Poster files in uploads/posters/ (film-<id>.jpg, from TMDB).
UPDATE Films SET image = CONCAT('film-', id, '.jpg');
