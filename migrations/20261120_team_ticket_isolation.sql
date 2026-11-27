ALTER TABLE legticket
	ADD COLUMN team_id INT NOT NULL DEFAULT 0 AFTER id,
	ADD INDEX idx_legticket_team_created (team_id, created_at);
