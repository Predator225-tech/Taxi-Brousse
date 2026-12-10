<?php 
    declare(strict_types=1);
    namespace App\Controller;

    use App\Model\Customers;
    use App\Model\User;
    use flight\Engine;
    use flight\Session;
    use flight\database\SimplePdo;

    class AuthController{
        private Engine $app;
        private SimplePdo $db;
        private Session $session;

        public function __construct(Engine $app, SimplePdo $db, Session $session){
            $this->app =  $app;
            $this->db = $db;
            $this->session = $session;
        }

        public function showRegister(): void {
            $this->app->render('auth/register');

        }

        public function register(): void{
            $data = $this->app->request()->data;
            $fullName = '';
            $email ='';
            $password='';
            $phone = '';
            $cinOrId = '';
            $address = '';
            
            if(isset($data['full_name'])){
                $fullName = trim((string) $data['full_name'] );
            }

            if(isset($data['email'])){
                $email = trim((string) $data['email'] );
            }

            if(isset($data['password'])){
                $password = trim((string) $data['password'] );
            }

            if(isset($data['phone'])){
                $phone = trim((string) $data['phone']);
            }

            if(isset($data['cin_or_id'])){
                $cinOrId = trim((string) $data['cin_or_id']);
            }

            if(isset($data['address'])){
                $address = trim((string) $data['address']);
            }

            if($fullName === '' || $email ==='' || $password ===''){
                $this->app->render('auth/register',['error'=> 'Tous les champs sont obligatoires.']);
                return;
            }

            $existing = new User($this->db);
            $existing->eq('email', $email)->find();
            if($existing->isHydrated()){
                $this->app->render('auth/register',['error'=>'Cet email est deja utilise']);
                return;
            }

            $user = new User($this->db);
            $user->full_name = $fullName;
            $user->email= $email;
            $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
            $user->role = 'utilisateur';
            $user->is_active = 1;
            $user->save();

            $customers = new Customers($this->db);
            $customers->create([
                'full_name' => $fullName,
                'phone' => $phone,
                'cin_or_id' => $cinOrId,
                'address' => $address,
            ]);

            $this->app->redirect('/login');
        }

        public function showLogin(): void {
            $this->app->render('auth/login');
        }

        public function login(): void {
            $data = $this->app->request()->data;

            $email ='';
            $password='';

            if(isset($data['email'])){
                $email = trim((string) $data['email']);
            }
            if(isset($data['password'])){
                $password = (string) $data['password'];
            }

            $user = new User($this->db);
            $user->eq('email',$email)->eq('is_active', 1)->find();

            if(!$user->isHydrated()|| !password_verify($password, $user->password_hash)){
                $this->app->render('auth/login',['error'=> 'Email ou mot de passe incorrect.']);
                return;
            }

            $this->session->set('user', [
                'id' => (int) $user->id,
                'full_name' => $user->full_name,
                'role' => $user->role,
            ]);

            $this->app->redirect('/');

        }

        public function logout(): void {
            $this->session->clear();
            $this->app->redirect('/login');
        }
    }