<?php
/**
 * Created by PhpStorm.
 * User: leila
 * Date: 30/08/2021
 * Time: 21:52
 */

require_once 'BaseController.php';
require_once  __DIR__.'/../models/UserModel.php';
require_once  __DIR__.'/../libs/SessionHelper.php';

define('KEY_ACCESS',"lorena");

class LoginController extends BaseController
{
    function __construct()
    {
        parent::__construct();
        $this->model = new UserModel();
    }

    function login(){

        $username =  $_GET['name'];
        $password =  $_GET['hash_password'];
        $passwordHashed = SessionHelper::passwordToHash($password);

        error_log( $_GET['name']);

        error_log($_GET['hash_password']);
        error_log($passwordHashed);

        $user = $this->model->find(array('name = "'.$username.'"','hash_password = "'.$passwordHashed.'"'));

        if($user){
            $token = SessionHelper::genrateSessionToken();
            $this->model->update($user['id'],array('token' => $token));
            $result = array('token' => $token,'name' => $user['name'],'id' => $user['id'], 'level' => $user['level'], 'category' => $user['category']);
            $this->returnSuccess(200,$result);
        }else{
            $this->returnError(401,'Usuario o contraseña incorrecto');
        }

    }

    function register(){

        if($_GET['key_access'] == KEY_ACCESS){
            $data = (array)json_decode(file_get_contents("php://input"));

            unset($data['id']);
            $res = $this->model->save($data);
            if($res<0){
                $this->returnError(404,null);
            }else{
                $inserted = $this->model->findById($res);

                $this->mail($inserted['mail'],$inserted['hash_password']);

                $hash_password=SessionHelper::passwordToHash($inserted['hash_password']);;
                $this->model->update($inserted['id'],array('hash_password' => $hash_password));
                $this->returnSuccess(201,$inserted);
            }
        }else{
            $this->returnError(400,"Codigo de acceso no valido");
        }
    }


    function post(){
        if(isset($_GET['method'])){
            $this->method();
        }else{
            $this->beforeMethod();
            $data = (array)json_decode(file_get_contents("php://input"));
            unset($data['id']);
            $res = $this->getModel()->save($data);
            if($res<0){
                $this->returnError(404,null);
            }else{
                $inserted = $this->getModel()->findById($res);
                $this->returnSuccess(201,$inserted);
            }
        }
    }

    function mail($mail,$password){

        $to = $mail;
        $subject = "Contraseña app";
        $txt = "Contraseña : ".$password;
        mail($to,$subject,$txt);
    }

    function resetPassword()
    {
        // Tu app envía el token en la cabecera "Session"
        $adminToken = $_SERVER['HTTP_SESSION'] ?? '';

        if ($adminToken === '') {
            $this->returnError(401, 'Token de administrador requerido');
            return;
        }

        // Verificar que el token pertenezca a un administrador
        $admin = $this->model->find([
            'token = "' . addslashes($adminToken) . '"',
            'level = "admin"'
        ]);

        if (!$admin) {
            $this->returnError(403, 'No tenés permisos de administrador');
            return;
        }

        // Leer los datos enviados en JSON
        $data = json_decode(file_get_contents('php://input'), true);

        $userId = (int)($data['user_id'] ?? 0);
        $newPassword = trim($data['password'] ?? '');

        if ($userId <= 0) {
            $this->returnError(400, 'ID de usuario inválido');
            return;
        }

        if ($newPassword === '') {
            $this->returnError(400, 'La nueva contraseña es obligatoria');
            return;
        }

        if (strlen($newPassword) < 6) {
            $this->returnError(
                400,
                'La contraseña debe tener al menos 6 caracteres'
            );
            return;
        }

        // Buscar el usuario cuya contraseña se quiere cambiar
        $user = $this->model->findById($userId);

        if (!$user) {
            $this->returnError(404, 'Usuario no encontrado');
            return;
        }

        // Usar el mismo método de hash que usa el login
        $passwordHashed = SessionHelper::passwordToHash($newPassword);

        // Actualizar contraseña y cerrar sesiones anteriores
        $updated = $this->model->update($userId, [
            'hash_password' => $passwordHashed,
            'token' => null
        ]);

        if (!$updated) {
            $this->returnError(500, 'No se pudo actualizar la contraseña');
            return;
        }

        $this->returnSuccess(200, [
            'message' => 'Contraseña blanqueada correctamente'
        ]);
    }
}