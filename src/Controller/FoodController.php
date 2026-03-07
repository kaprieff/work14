<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Dish;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FoodController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('food/index.html.twig', [
            'controller_name' => 'FoodController',
        ]);
    }

    #[Route('/clients-orders', name: 'clients_orders')]
    public function clientsOrders(EntityManagerInterface $em): Response
    {
        $qb = $em->createQueryBuilder();
        
        $qb->select('c.name', 'c.phone', 'COUNT(o.id) as order_count')
           ->from('App\Entity\Client', 'c')
           ->leftJoin('c.orders', 'o')
           ->groupBy('c.id')
           ->orderBy('order_count', 'DESC');
        
        $clients = $qb->getQuery()->getResult();
        
        return $this->render('food/clients_orders.html.twig', [
            'clients' => $clients
        ]);
    }

    #[Route('/orders-with-total', name: 'orders_with_total')]
    public function ordersWithTotal(EntityManagerInterface $em): Response
    {
        $orders = [];
        
        $qb = $em->createQueryBuilder();
        $qb->select('o')
           ->from('App\Entity\Order', 'o')
           ->join('o.client', 'c')
           ->orderBy('o.createdAt', 'DESC');
        
        $customerOrders = $qb->getQuery()->getResult();
        
        foreach ($customerOrders as $order) {
            $dishesList = [];
            $totalAmount = 0;
            
            foreach ($order->getDishes() as $dish) {
                $dishesList[] = $dish->getName();
                $totalAmount += $dish->getPrice();
            }
            
            $orders[] = [
                'order_id' => $order->getId(),
                'created_at' => $order->getCreatedAt(),
                'client_name' => $order->getClient()->getName(),
                'dishes_list' => implode(', ', $dishesList),
                'total_amount' => $totalAmount
            ];
        }
        
        return $this->render('food/orders_with_total.html.twig', [
            'orders' => $orders
        ]);
    }

    #[Route('/top-3-clients', name: 'top_3_clients')]
    public function top3Clients(EntityManagerInterface $em): Response
    {
        $qb = $em->createQueryBuilder();
        
        $qb->select('c.name', 'c.phone', 'COUNT(DISTINCT o.id) as total_orders')
           ->addSelect('SUM(d.price) as total_spent')
           ->from('App\Entity\Client', 'c')
           ->join('c.orders', 'o')
           ->join('o.dishes', 'd')
           ->groupBy('c.id')
           ->orderBy('total_spent', 'DESC')
           ->setMaxResults(3);
        
        $topClients = $qb->getQuery()->getResult();
        
        return $this->render('food/top_3_clients.html.twig', [
            'top_clients' => $topClients
        ]);
    }

    #[Route('/average-order', name: 'average_order')]
    public function averageOrder(EntityManagerInterface $em): Response
    {
        $qb = $em->createQueryBuilder();
        
        $qb->select('o.id', 'SUM(d.price) as order_total')
           ->from('App\Entity\Order', 'o')
           ->join('o.dishes', 'd')
           ->groupBy('o.id');
        
        $orderTotals = $qb->getQuery()->getResult();
        
        $average = 0;
        if (!empty($orderTotals)) {
            $totalSum = 0;
            foreach ($orderTotals as $order) {
                $totalSum += $order['order_total'];
            }
            $average = $totalSum / count($orderTotals);
        }
        
        return $this->render('food/average_order.html.twig', [
            'average' => round($average, 2)
        ]);
    }

    #[Route('/most-expensive-dish', name: 'most_expensive_dish')]
    public function mostExpensiveDish(EntityManagerInterface $em): Response
    {
        $qb = $em->createQueryBuilder();
        
        $qb->select('d')
           ->from('App\Entity\Dish', 'd')
           ->orderBy('d.price', 'DESC')
           ->setMaxResults(1);
        
        $expensiveDish = $qb->getQuery()->getOneOrNullResult();
        
        return $this->render('food/most_expensive_dish.html.twig', [
            'dish' => $expensiveDish
        ]);
    }

    #[Route('/add-test-data', name: 'add_test_data')]
    public function addTestData(EntityManagerInterface $em): Response
    {
        $clientCount = (int) $em->createQuery('SELECT COUNT(c) FROM App\Entity\Client c')->getSingleScalarResult();
        
        if ($clientCount > 0) {
            return new Response('Тестовые данные уже существуют! <a href="/">Вернуться на главную</a>');
        }
        
        $client1 = new Client();
        $client1->setName('Иван Иванов');
        $client1->setPhone('+7-900-111-22-33');
        
        $client2 = new Client();
        $client2->setName('Петр Петров');
        $client2->setPhone('+7-900-444-55-66');
        
        $client3 = new Client();
        $client3->setName('Мария Сидорова');
        $client3->setPhone('+7-900-777-88-99');
        
        $em->persist($client1);
        $em->persist($client2);
        $em->persist($client3);
        
        $dish1 = new Dish();
        $dish1->setName('Борщ');
        $dish1->setPrice(350);
        
        $dish2 = new Dish();
        $dish2->setName('Пельмени');
        $dish2->setPrice(450);
        
        $dish3 = new Dish();
        $dish3->setName('Салат Цезарь');
        $dish3->setPrice(400);
        
        $dish4 = new Dish();
        $dish4->setName('Стейк из лосося');
        $dish4->setPrice(1200);
        
        $dish5 = new Dish();
        $dish5->setName('Тирамису');
        $dish5->setPrice(300);
        
        $em->persist($dish1);
        $em->persist($dish2);
        $em->persist($dish3);
        $em->persist($dish4);
        $em->persist($dish5);
        
        $order1 = new Order();
        $order1->setClient($client1);
        $order1->addDish($dish1);
        $order1->addDish($dish2);
        
        $order2 = new Order();
        $order2->setClient($client1);
        $order2->addDish($dish3);
        
        $order3 = new Order();
        $order3->setClient($client2);
        $order3->addDish($dish4);
        $order3->addDish($dish5);
        
        $order4 = new Order();
        $order4->setClient($client3);
        $order4->addDish($dish1);
        $order4->addDish($dish2);
        $order4->addDish($dish3);
        
        $order5 = new Order();
        $order5->setClient($client1);
        $order5->addDish($dish5);
        
        $em->persist($order1);
        $em->persist($order2);
        $em->persist($order3);
        $em->persist($order4);
        $em->persist($order5);
        
        $em->flush();
        
        return new Response('✅ Тестовые данные добавлены! <a href="/">Вернуться на главную</a>');
    }
}