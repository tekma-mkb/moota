# Application Architecture

## Overview
This application follows a clean architecture pattern with separation of concerns across multiple layers.

## Architecture Layers

### 1. Controllers Layer (`app/Http/Controllers/`)
- **Responsibility**: Handle HTTP requests, validate input, and return responses
- **Dependencies**: Services
- **Key Principles**:
  - Thin controllers - minimal business logic
  - Request validation using Form Requests
  - Response formatting using Resources
  - Lazy loading expensive data operations

### 2. Services Layer (`app/Services/`)
- **Responsibility**: Business logic, data transformation, and orchestration
- **Dependencies**: Repositories
- **Key Principles**:
  - Contains complex business rules
  - Coordinates between multiple repositories
  - Handles transactions and data consistency
  - Returns data in array format for controllers

### 3. Repositories Layer (`app/Repositories/`)
- **Responsibility**: Data access abstraction
- **Dependencies**: Models (Eloquent)
- **Key Principles**:
  - Database query construction
  - Eloquent model operations
  - Query optimization with selective columns
  - Returns Eloquent models/collections

### 4. Models Layer (`app/Models/`)
- **Responsibility**: Data structure and relationships
- **Dependencies**: Database
- **Key Principles**:
  - Eloquent ORM models
  - Define relationships
  - Model-specific methods
  - Accessors and mutators

## Design Patterns

### Repository Pattern
- **Interface**: `App\Interfaces\RepositoryInterface`
- **Base Class**: `App\Repositories\BaseRepository`
- **Purpose**: Abstract database operations and provide clean data access API

### Service Pattern
- **Interface**: `App\Interfaces\ServiceInterface`
- **Base Class**: `App\Services\BaseService`
- **Purpose**: Encapsulate business logic and orchestrate repository operations

### Lazy Loading Pattern
- **Implementation**: Inertia.js lazy props
- **Purpose**: Defer expensive data loading until after initial page render
- **Usage**: `$this->lazyLoad(fn () => $service->getHeavyData())`

### Dependency Injection
- All dependencies injected through constructors
- Laravel Service Providers manage binding
- Type-hinted dependencies for automatic resolution

## Directory Structure

```
app/
├── Http/
│   ├── Controllers/      # HTTP request handlers
│   ├── Requests/         # Form request validation
│   ├── Resources/        # API resource transformers
│   └── Middleware/       # HTTP middleware
├── Models/              # Eloquent models
├── Repositories/        # Data access layer
│   ├── BaseRepository.php
│   ├── CustomerRepository.php
│   ├── ShipmentRepository.php
│   └── ...
├── Services/            # Business logic layer
│   ├── BaseService.php
│   ├── CustomerService.php
│   ├── ShipmentService.php
│   └── ...
├── Interfaces/          # Contracts
│   ├── RepositoryInterface.php
│   └── ServiceInterface.php
└── Providers/           # Service container bindings
    ├── RepositoryServiceProvider.php
    └── ServiceProvider.php
```

## Data Flow Example

### Create Operation
1. **Controller** receives HTTP request with data
2. **Controller** validates data using Form Request
3. **Controller** calls **Service** method with validated data
4. **Service** applies business logic and calls **Repository**
5. **Repository** creates Eloquent model and saves to database
6. **Repository** returns model to **Service**
7. **Service** performs additional operations (calculations, relations)
8. **Service** returns array to **Controller**
9. **Controller** transforms data using **Resource**
10. **Controller** returns HTTP response

### Read Operation with Lazy Loading
1. **Controller** receives HTTP request
2. **Controller** calls **Service** method with lazy callback
3. **Service** returns immediate data
4. **Controller** renders page with lazy props
5. Frontend sends lazy request for heavy data
6. **Controller** executes lazy callback
7. **Service** fetches heavy data from **Repository**
8. **Controller** returns partial response with lazy data

## Benefits

### Separation of Concerns
- Each layer has specific responsibility
- Easy to maintain and modify individual components
- Reduced coupling between components

### Performance Optimization
- Lazy loading reduces initial page load time
- Query optimization with selective columns
- Bulk operations for better database performance
- Efficient data transfer

### Testability
- Each layer can be tested independently
- Easy to mock dependencies
- Business logic isolated from HTTP/database concerns

### Scalability
- Easy to add new features
- Simple to modify business logic without affecting controllers
- Database changes isolated in repositories

### Maintainability
- Clean code organization
- Consistent patterns across the application
- Easy for developers to understand and follow

## Best Practices

1. **Controllers**: Keep thin, delegate to services, use lazy loading for expensive operations
2. **Services**: Contain business logic, use repositories, prepare data for lazy loading
3. **Repositories**: Handle database operations only, optimize queries with select()
4. **Models**: Define data structure and relationships
5. **Resources**: Transform data for API responses
6. **Requests**: Validate incoming data
7. **Interfaces**: Define contracts for services/repositories
8. **Service Providers**: Manage dependency injection bindings
9. **Lazy Loading**: Use for expensive data operations that aren't needed immediately
10. **Query Optimization**: Always select specific columns, use eager loading efficiently