<?php
declare(strict_types=1);

final class HomeController extends Controller
{
    public function index(): never
    {
        $this->redirect(!empty($_SESSION['user']['id']) ? 'pos' : 'auth/login');
    }
}
