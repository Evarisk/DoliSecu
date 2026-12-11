-- Copyright (C) 2026 EVARISK <technique@evarisk.com>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see https://www.gnu.org/licenses/.

-- Openings of the module installation, wrong codes and installations. Never purged: it is the trace
-- of who installed what.
CREATE TABLE llx_dolisecu_module_deployment(
	rowid     integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	login     varchar(128) NOT NULL,
	ip        varchar(250) NOT NULL,
	datec     datetime     NOT NULL,
	date_end  datetime,
	status    varchar(16)  NOT NULL,
	totp_step integer,
	note      varchar(255)
) ENGINE=innodb;
