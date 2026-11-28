<?php
/*
AdminController  =  the admin area (teacher requirement: a backend for the site owner, password protected with a session).
Only users with the role "admin" get here: index.php checks the role BEFORE this class is even created
(route access 'admin'). More admin tools (site texts, users, ban, posts, comments, reports) come step by step.

  index   the dashboard: the numbers of the site at a glance
*/
class AdminController extends BaseController
{
    public function index(): void
    {
        // The model counts members, posts, comments and so on. The controller only hands the numbers to the view.
        $admin   = new AdminModel($this->db);
        $numbers = $admin->dashboardNumbers();

        $this->render('admin/index', ['title' => 'Admin area', 'numbers' => $numbers]);
    }
}
