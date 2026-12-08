<?php
ob_start();
$action = $_GET['action'] ?? '';
include __DIR__ . '/admin_class.php';
$crud = new Action();

if ($action == 'login') {
	$login = $crud->login();
	if ($login !== null) {
		echo $login;
	}
}
if ($action == 'logout') {
	$logout = $crud->logout();
	if ($logout) {
		echo $logout;
	}
}
if ($action == 'save_user') {
	$save = $crud->save_user();
	if ($save !== null) {
		echo $save;
	}
}
if ($action == 'delete_user') {
	$save = $crud->delete_user();
	if ($save) {
		echo $save;
	}
}
if ($action == 'signup') {
	$save = $crud->signup();
	if ($save !== null) {
		echo $save;
	}
}
if ($action == 'save_settings') {
	$save = $crud->save_settings();
	if ($save) {
		echo $save;
	}
}
if ($action == 'save_establishment') {
	$save = $crud->save_establishment();
	if ($save) {
		echo $save;
	}
}
if ($action == 'delete_establishment') {
	$save = $crud->delete_establishment();
	if ($save) {
		echo $save;
	}
}
if ($action == 'save_person') {
	$save = $crud->save_person();
	if ($save) {
		echo $save;
	}
}
if ($action == 'delete_person') {
	$save = $crud->delete_person();
	if ($save) {
		echo $save;
	}
}
if ($action == 'save_track') {
	$save = $crud->save_track();
	if ($save) {
		echo $save;
	}
}
if ($action == 'delete_track' || $action == 'delete_records') {
	$save = $crud->delete_track();
	if ($save) {
		echo $save;
	}
}
if ($action == 'get_pdetails') {
	$get = $crud->get_pdetails();
	if ($get) {
		echo $get;
	}
}
