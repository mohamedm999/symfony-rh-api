# 🏢 Symfony RH API — Gestion des Ressources Humaines

API REST complète de gestion RH développée avec **Symfony 7.1**, **Doctrine ORM** et **JWT Authentication**.

## 🚀 Fonctionnalités

- **Authentification JWT** — Register, Login, routes protégées par rôles (ROLE_USER / ROLE_ADMIN)
- **Gestion des Départements** — CRUD complet avec comptage d'employés, recherche full-text
- **Gestion des Employés** — CRUD, filtres avancés (statut, contrat, département), pagination, tri, statistiques
- **Gestion des Congés** — Demandes de congé avec workflow (pending → approved/rejected), détection de chevauchements
- **Contrôle d'accès par rôles** — Admin seul peut créer/modifier/supprimer, User peut consulter

## 🛠 Stack Technique

| Composant        | Technologie                        |
|------------------|------------------------------------|
| Framework        | Symfony 7.1                        |
| ORM              | Doctrine ORM 3.x                   |
| Authentification | Lexik JWT Bundle 2.x               |
| Base de données  | PostgreSQL 15                      |
| Validation       | Symfony Validator                  |
| Tests            | PHPUnit 10                         |
| PHP              | 8.1+                               |

## 📁 Structure du Projet

```
src/
├── Controller/
│   ├── AuthController.php          # Register + /me
│   ├── DepartmentController.php    # CRUD départements
│   ├── EmployeeController.php      # CRUD employés + stats + filtres
│   └── LeaveRequestController.php  # Congés + approve/reject
├── Entity/
│   ├── User.php                    # Authentification
│   ├── Department.php              # Département
│   ├── Employee.php                # Employé (CDI/CDD/stage)
│   └── LeaveRequest.php            # Demande de congé
├── Repository/
│   ├── EmployeeRepository.php      # Filtres avancés + stats SQL
│   ├── DepartmentRepository.php    # Recherche full-text
│   ├── LeaveRequestRepository.php  # Filtres + détection chevauchements
│   └── UserRepository.php
└── tests/
    └── Controller/
        └── EmployeeControllerTest.php
```

## ⚙️ Installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/mohamedm999/symfony-rh-api.git
cd symfony-rh-api

# 2. Installer les dépendances
composer install

# 3. Configurer l'environnement
cp .env.example .env
# Editer .env avec vos paramètres DB et JWT

# 4. Générer les clés JWT
mkdir -p config/jwt
openssl genrsa -out config/jwt/private.pem -aes256 4096
openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem

# 5. Créer la base de données
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 6. Lancer le serveur
symfony server:start
```

## 🔐 Authentification

### Register
```http
POST /api/auth/register
Content-Type: application/json

{
  "email": "admin@rh.ma",
  "password": "password123",
  "firstName": "Mohamed",
  "lastName": "Admin",
  "roles": ["ROLE_ADMIN"]
}
```

### Login
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "admin@rh.ma",
  "password": "password123"
}
```
**Réponse :**
```json
{ "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..." }
```

Utiliser le token dans les requêtes suivantes :
```
Authorization: Bearer <token>
```

## 📋 Endpoints API

### Départements
| Méthode | URL                    | Rôle  | Description             |
|---------|------------------------|-------|-------------------------|
| GET     | /api/departments       | USER  | Liste des départements  |
| GET     | /api/departments/{id}  | USER  | Détail + employés       |
| POST    | /api/departments       | ADMIN | Créer un département    |
| PUT     | /api/departments/{id}  | ADMIN | Modifier                |
| DELETE  | /api/departments/{id}  | ADMIN | Supprimer               |

### Employés
| Méthode | URL                       | Rôle  | Description                              |
|---------|---------------------------|-------|------------------------------------------|
| GET     | /api/employees            | USER  | Liste filtrée, paginée, triée            |
| GET     | /api/employees/stats      | ADMIN | Statistiques RH (statuts, contrats, etc.)|
| GET     | /api/employees/{id}       | USER  | Détail + congés                          |
| POST    | /api/employees            | ADMIN | Créer un employé                         |
| PUT     | /api/employees/{id}       | ADMIN | Modifier                                 |
| DELETE  | /api/employees/{id}       | ADMIN | Supprimer                                |

**Query params disponibles pour GET /api/employees :**
```
?search=Mohamed
?department=1
?status=active
?contractType=CDI
?page=1&limit=10
?sortBy=lastName&sortDir=ASC
```

### Congés
| Méthode | URL                        | Rôle  | Description            |
|---------|----------------------------|-------|------------------------|
| GET     | /api/leaves                | USER  | Liste des congés       |
| GET     | /api/leaves/{id}           | USER  | Détail                 |
| POST    | /api/leaves                | USER  | Soumettre une demande  |
| PATCH   | /api/leaves/{id}/approve   | ADMIN | Approuver              |
| PATCH   | /api/leaves/{id}/reject    | ADMIN | Rejeter                |
| DELETE  | /api/leaves/{id}           | ADMIN | Supprimer              |

## 📊 Exemple de réponse — Statistiques RH

```json
{
  "total": 45,
  "byStatus": [
    { "status": "active",   "count": 38 },
    { "status": "on_leave", "count": 5  },
    { "status": "inactive", "count": 2  }
  ],
  "byContractType": [
    { "contractType": "CDI",   "count": 30 },
    { "contractType": "CDD",   "count": 10 },
    { "contractType": "stage", "count": 5  }
  ],
  "byDepartment": [
    { "name": "Technique",   "count": 15 },
    { "name": "Commercial",  "count": 12 }
  ],
  "averageSalary": 12500.00
}
```

## 🧪 Tests

```bash
php bin/phpunit
```

## 🔒 Sécurité

- Tokens JWT signés avec RSA 4096 bits
- TTL configurable (défaut : 3600s)
- Rôles : `ROLE_USER` (lecture) / `ROLE_ADMIN` (écriture)
- Validation des données sur toutes les entrées
- Protection CORS via NelmioCorsBundle

## 👤 Auteur

**Mohamed Moukhtari** — [github.com/mohamedm999](https://github.com/mohamedm999)
