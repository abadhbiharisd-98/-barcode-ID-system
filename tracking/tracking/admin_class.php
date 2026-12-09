<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');

class Action {
	private $db;

	public function __construct() {
		ob_start();
		include __DIR__ . '/db_connect.php';
		$this->db = isset($conn) && ($conn instanceof mysqli) ? $conn : null;
	}

	public function __destruct() {
		if ($this->db instanceof mysqli) {
			@$this->db->close();
		}
		if (ob_get_level() > 0) {
			@ob_end_flush();
		}
	}

	private function hasDb() {
		return ($this->db instanceof mysqli) && !$this->db->connect_errno;
	}

	private function esc($value) {
		if (!$this->hasDb()) {
			return (string) $value;
		}
		return $this->db->real_escape_string((string) $value);
	}

	public function login() {
		if (!$this->hasDb()) {
			return -1;
		}
		$tblChk = $this->db->query("SHOW TABLES LIKE 'users'");
		if (!$tblChk || !($tblChk instanceof mysqli_result) || $tblChk->num_rows === 0) {
			return -1;
		}
		$username = $this->esc(trim((string) ($_POST['username'] ?? '')));
		$password = md5((string) ($_POST['password'] ?? ''));
		$qry = $this->db->query("SELECT * FROM users WHERE username = '" . $username . "' AND password = '" . $password . "' LIMIT 1");
		if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
			$row = $qry->fetch_assoc();
			if (is_array($row)) {
				foreach ($row as $key => $value) {
					if ($key !== 'password' && $key !== 'passwors' && !is_numeric($key)) {
						$_SESSION['login_' . $key] = $value;
					}
				}
				return 1;
			}
		}
		return 3;
	}

	public function logout() {
		if (session_status() === PHP_SESSION_ACTIVE) {
			$_SESSION = array();
			session_destroy();
		}
		header("Location: login.php");
		exit;
	}

	public function save_user() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
		$name = $this->esc($_POST['name'] ?? '');
		$username = $this->esc(trim((string) ($_POST['username'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$type = isset($_POST['type']) ? (int) $_POST['type'] : 2;
		$establishment_id = ($type === 1) ? 0 : (int) ($_POST['establishment_id'] ?? 0);

		$data = " name = '$name' ";
		$data .= ", username = '$username' ";
		if (!empty($password)) {
			$data .= ", password = '" . md5($password) . "' ";
		} elseif ($id === 0) {
			$data .= ", password = '' ";
		}
		$data .= ", type = '$type' ";
		$data .= ", establishment_id = '$establishment_id' ";

		$chkSql = "SELECT id FROM users WHERE username = '$username'";
		if ($id > 0) {
			$chkSql .= " AND id != $id";
		}
		$chkQry = $this->db->query($chkSql);
		$chk = ($chkQry && $chkQry instanceof mysqli_result) ? $chkQry->num_rows : 0;
		if ($chk > 0) {
			return 2;
		}

		if ($id === 0) {
			$save = $this->db->query("INSERT INTO users SET " . $data);
		} else {
			$save = $this->db->query("UPDATE users SET " . $data . " WHERE id = " . $id);
		}
		if ($save) {
			return 1;
		}
		return 0;
	}

	public function delete_user() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = (int) ($_POST['id'] ?? 0);
		if ($id <= 0) {
			return 0;
		}
		$delete = $this->db->query("DELETE FROM users WHERE id = " . $id);
		if ($delete) {
			return 1;
		}
		return 0;
	}

	public function signup() {
		if (!$this->hasDb()) {
			return 0;
		}
		$name = $this->esc($_POST['name'] ?? '');
		$email = $this->esc($_POST['email'] ?? '');
		$password = (string) ($_POST['password'] ?? '');

		$data = " name = '$name' ";
		$data .= ", username = '$email' ";
		$data .= ", password = '" . md5($password) . "' ";
		$data .= ", type = 3";
		$data .= ", establishment_id = 0";

		$chkQry = $this->db->query("SELECT id FROM users WHERE username = '$email'");
		$chk = ($chkQry && $chkQry instanceof mysqli_result) ? $chkQry->num_rows : 0;
		if ($chk > 0) {
			return 2;
		}

		$save = $this->db->query("INSERT INTO users SET " . $data);
		if ($save) {
			$qry = $this->db->query("SELECT * FROM users WHERE username = '" . $email . "' AND password = '" . md5($password) . "' LIMIT 1");
			if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
				$row = $qry->fetch_assoc();
				if (is_array($row)) {
					foreach ($row as $key => $value) {
						if ($key !== 'password' && $key !== 'passwors' && !is_numeric($key)) {
							$_SESSION['login_' . $key] = $value;
						}
					}
				}
			}
			return 1;
		}
		return 0;
	}

	public function save_settings() {
		if (!$this->hasDb()) {
			return 0;
		}
		$name = $this->esc(str_replace("'", "&#x2019;", $_POST['name'] ?? ''));
		$email = $this->esc($_POST['email'] ?? '');
		$contact = $this->esc($_POST['contact'] ?? '');
		$about = $this->esc(htmlentities(str_replace("'", "&#x2019;", $_POST['about'] ?? '')));

		$data = " name = '$name' ";
		$data .= ", email = '$email' ";
		$data .= ", contact = '$contact' ";
		$data .= ", about_content = '$about' ";

		if (isset($_FILES['img']['tmp_name']) && $_FILES['img']['tmp_name'] !== '') {
			$fname = strtotime(date('y-m-d H:i')) . '_' . basename($_FILES['img']['name']);
			move_uploaded_file($_FILES['img']['tmp_name'], __DIR__ . '/assets/img/' . $fname);
			$data .= ", cover_img = '" . $this->esc($fname) . "' ";
		}

		$chk = $this->db->query("SELECT * FROM system_settings");
		if ($chk && $chk instanceof mysqli_result && $chk->num_rows > 0) {
			$save = $this->db->query("UPDATE system_settings SET " . $data);
		} else {
			$save = $this->db->query("INSERT INTO system_settings SET " . $data);
		}
		if ($save) {
			$queryRes = $this->db->query("SELECT * FROM system_settings LIMIT 1");
			if ($queryRes && $queryRes instanceof mysqli_result) {
				$query = $queryRes->fetch_assoc();
				if (is_array($query)) {
					foreach ($query as $key => $value) {
						if (!is_numeric($key)) {
							$_SESSION['setting_' . $key] = $value;
						}
					}
				}
			}
			return 1;
		}
		return 0;
	}

	public function save_establishment() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
		$name = $this->esc($_POST['name'] ?? '');
		$address = $this->esc($_POST['address'] ?? '');

		$data = " name = '$name' ";
		$data .= ", address = '$address' ";
		if ($id === 0) {
			$save = $this->db->query("INSERT INTO establishments SET " . $data);
		} else {
			$save = $this->db->query("UPDATE establishments SET " . $data . " WHERE id = " . $id);
		}
		if ($save) {
			return 1;
		}
		return 0;
	}

	public function delete_establishment() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = (int) ($_POST['id'] ?? 0);
		if ($id <= 0) {
			return 0;
		}
		$delete = $this->db->query("DELETE FROM establishments WHERE id = " . $id);
		if ($delete) {
			return 1;
		}
		return 0;
	}

	public function save_person() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
		$lastname = $this->esc($_POST['lastname'] ?? '');
		$firstname = $this->esc($_POST['firstname'] ?? '');
		$middlename = $this->esc($_POST['middlename'] ?? '');
		$address = $this->esc($_POST['address'] ?? '');
		$street = $this->esc($_POST['street'] ?? '');
		$baranggay = $this->esc($_POST['baranggay'] ?? '');
		$city = $this->esc($_POST['city'] ?? '');
		$state = $this->esc($_POST['state'] ?? '');
		$zip_code = $this->esc($_POST['zip_code'] ?? '');

		$data = " lastname = '$lastname' ";
		$data .= ", firstname = '$firstname' ";
		$data .= ", middlename = '$middlename' ";
		$data .= ", address = '$address' ";
		$data .= ", street = '$street' ";
		$data .= ", baranggay = '$baranggay' ";
		$data .= ", city = '$city' ";
		$data .= ", state = '$state' ";
		$data .= ", zip_code = '$zip_code' ";

		if ($id === 0) {
			$tracking_id = sprintf("%010d", mt_rand(1, 999999999));
			$attempts = 0;
			while ($attempts < 20) {
				$checkQry = $this->db->query("SELECT id FROM persons WHERE tracking_id = '" . $this->esc($tracking_id) . "'");
				$check = ($checkQry && $checkQry instanceof mysqli_result) ? $checkQry->num_rows : 0;
				if ($check > 0) {
					$tracking_id = sprintf("%010d", mt_rand(1, 999999999));
					$attempts++;
				} else {
					break;
				}
			}
			$data .= ", tracking_id = '" . $this->esc($tracking_id) . "' ";
			$save = $this->db->query("INSERT INTO persons SET " . $data);
		} else {
			$save = $this->db->query("UPDATE persons SET " . $data . " WHERE id = " . $id);
		}
		if ($save) {
			return 1;
		}
		return 0;
	}

	public function delete_person() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = (int) ($_POST['id'] ?? 0);
		if ($id <= 0) {
			return 0;
		}
		$delete = $this->db->query("DELETE FROM persons WHERE id = " . $id);
		if ($delete) {
			return 1;
		}
		return 0;
	}

	public function save_track() {
		if (!$this->hasDb()) {
			return json_encode(array("status" => 0));
		}
		$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
		$person_id = (int) ($_POST['person_id'] ?? 0);
		$establishment_id = (int) ($_POST['establishment_id'] ?? 0);
		$temperature = $this->esc($_POST['temperature'] ?? '');
		$transaction = $this->esc($_POST['transaction'] ?? '');

		$data = " person_id = '$person_id' ";
		$data .= ", establishment_id = '$establishment_id' ";
		$data .= ", temperature = '$temperature' ";
		$data .= ", transaction = '$transaction' ";

		if ($id === 0) {
			$save = $this->db->query("INSERT INTO person_tracks SET " . $data);
		} else {
			$save = $this->db->query("UPDATE person_tracks SET " . $data . " WHERE id = " . $id);
		}
		if ($save) {
			return json_encode(array("status" => 1, "id" => $id));
		}
		return json_encode(array("status" => 0));
	}

	public function delete_track() {
		if (!$this->hasDb()) {
			return 0;
		}
		$id = (int) ($_POST['id'] ?? 0);
		if ($id <= 0) {
			return 0;
		}
		$delete = $this->db->query("DELETE FROM person_tracks WHERE id = " . $id);
		if ($delete) {
			return 1;
		}
		return 0;
	}

	public function get_pdetails() {
		if (!$this->hasDb()) {
			return json_encode(array("status" => 2));
		}
		$tracking_id = $this->esc(trim((string) ($_POST['tracking_id'] ?? '')));
		$data = array();
		if ($tracking_id === '') {
			$data['status'] = 2;
			return json_encode($data);
		}
		$get = $this->db->query("SELECT *, concat(lastname,', ',firstname,' ',middlename) as name, concat(address,', ',street,', ',baranggay,', ',city,', ',state,', ',zip_code) as caddress FROM persons WHERE tracking_id = '$tracking_id' LIMIT 1");
		if ($get && $get instanceof mysqli_result && $get->num_rows > 0) {
			$row = $get->fetch_assoc();
			$data['status'] = 1;
			if (is_array($row)) {
				foreach ($row as $k => $v) {
					if (!is_numeric($k)) {
						if ($k === 'name') {
							$v = ucwords((string) $v);
						}
						$data[$k] = $v;
					}
				}
			}
		} else {
			$data['status'] = 2;
		}
		return json_encode($data);
	}
}
