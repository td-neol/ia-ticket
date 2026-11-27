ALTER TABLE legteam_member
	ADD COLUMN image VARCHAR(255) NOT NULL DEFAULT '' AFTER role_title;

ALTER TABLE legticket
	ADD COLUMN assigned_member_id INT NOT NULL DEFAULT 0 AFTER asigned_id,
	ADD INDEX idx_legticket_team_member (team_id, assigned_member_id);
