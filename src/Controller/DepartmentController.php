<?php

namespace App\Controller;

use App\Entity\Department;
use App\Repository\DepartmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/departments', name: 'api_departments_')]
#[IsGranted('ROLE_USER')]
class DepartmentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private DepartmentRepository   $repo,
        private ValidatorInterface     $validator,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $search = $request->query->get('search');
        $departments = $search
            ? $this->repo->findBySearch($search)
            : $this->repo->findAll();

        return $this->json([
            'total' => count($departments),
            'data'  => array_map(fn($d) => $this->serialize($d), $departments),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Department $department): JsonResponse
    {
        return $this->json($this->serialize($department, true));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $department = new Department();
        $this->hydrate($department, $data);

        $errors = $this->validator->validate($department);
        if (count($errors) > 0) {
            return $this->validationError($errors);
        }

        $this->em->persist($department);
        $this->em->flush();

        return $this->json($this->serialize($department), 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Department $department, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $this->hydrate($department, $data);

        $errors = $this->validator->validate($department);
        if (count($errors) > 0) {
            return $this->validationError($errors);
        }

        $this->em->flush();
        return $this->json($this->serialize($department));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Department $department): JsonResponse
    {
        if ($department->getEmployeeCount() > 0) {
            return $this->json([
                'error' => 'Impossible de supprimer un département contenant des employés.',
            ], 409);
        }

        $this->em->remove($department);
        $this->em->flush();
        return $this->json(['message' => 'Département supprimé.']);
    }

    private function hydrate(Department $d, array $data): void
    {
        if (isset($data['name']))        $d->setName($data['name']);
        if (isset($data['description'])) $d->setDescription($data['description']);
        if (isset($data['location']))    $d->setLocation($data['location']);
    }

    private function serialize(Department $d, bool $withEmployees = false): array
    {
        $result = [
            'id'             => $d->getId(),
            'name'           => $d->getName(),
            'description'    => $d->getDescription(),
            'location'       => $d->getLocation(),
            'employeeCount'  => $d->getEmployeeCount(),
            'createdAt'      => $d->getCreatedAt()->format('Y-m-d'),
        ];

        if ($withEmployees) {
            $result['employees'] = $d->getEmployees()->map(fn($e) => [
                'id'       => $e->getId(),
                'fullName' => $e->getFullName(),
                'position' => $e->getPosition(),
                'status'   => $e->getStatus(),
            ])->toArray();
        }

        return $result;
    }

    private function validationError($errors): JsonResponse
    {
        $messages = [];
        foreach ($errors as $e) {
            $messages[$e->getPropertyPath()] = $e->getMessage();
        }
        return $this->json(['errors' => $messages], 422);
    }
}
