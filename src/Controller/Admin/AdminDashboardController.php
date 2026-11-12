<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class AdminDashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_user_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('SpeedBat Administration');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users');
        yield MenuItem::linkTo(CompanyCrudController::class, 'Entreprises', 'fa fa-building');
        yield MenuItem::linkTo(ClientCrudController::class, 'Clients', 'fa fa-address-book');
        yield MenuItem::linkTo(ProjectCrudController::class, 'Chantiers', 'fa fa-hard-hat');
        yield MenuItem::linkTo(ZoneCrudController::class, 'Zones', 'fa fa-layer-group');
        yield MenuItem::linkTo(PhotoCrudController::class, 'Photos', 'fa fa-camera');
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkTo(KitCrudController::class, 'Kits', 'fa fa-cubes');
        yield MenuItem::linkTo(MaterialCrudController::class, 'Matériaux', 'fa fa-boxes-stacked');
        yield MenuItem::linkTo(KitMaterialCrudController::class, 'Composition des kits', 'fa fa-list');
    }
}
