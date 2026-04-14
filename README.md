# ERUDITE Learner

An AI-powered learning management system inspired by modern educational platforms, built with Laravel + React and MySQL.

## 🎯 Overview

ERUDITE Learner is a comprehensive learning management system that combines the power of AI with modern web technologies to deliver personalized learning experiences. The platform supports multiple user roles, course management, assessments, certifications, and advanced analytics.

## 🚀 Features

### Core Features
- **Multi-role Authentication**: Admin, Instructor, Learner, and Organization Admin roles
- **Course Management**: Create, edit, and publish courses with rich content
- **AI-Powered Course Creation**: Generate and enhance courses using AI assistance
- **Enrollment System**: Automated enrollment with progress tracking
- **Assessment & Evaluation**: Quizzes, assignments, and exams with auto-grading
- **Certificate Generation**: Automatic certificate issuance upon course completion
- **Learning Analytics**: Comprehensive analytics and reporting dashboard
- **AI Insights**: Personalized learning recommendations and insights

### Advanced Features
- **Multi-tenant Support**: Organizations can manage their own learning environments
- **Content Management**: Support for various content types (video, text, interactive)
- **Gamification**: Points, badges, and leaderboards
- **Real-time Progress Tracking**: Live progress updates and notifications
- **Mobile Responsive**: Fully responsive design for all devices
- **RESTful API**: Complete API for third-party integrations

## 🛠 Technology Stack

### Backend
- **Laravel 8**: PHP framework for the backend API
- **MySQL**: Database management
- **Sanctum**: API authentication
- **Eloquent ORM**: Database interactions

### Frontend
- **React 18**: Modern JavaScript library for UI
- **TypeScript**: Type-safe JavaScript
- **Material-UI (MUI)**: React component library
- **React Query**: Data fetching and state management
- **React Router**: Client-side routing

### Development Tools
- **Vite**: Build tool and development server
- **Composer**: PHP dependency management
- **npm**: Node.js package management

## 📋 Requirements

- PHP >= 7.3
- Node.js >= 14
- MySQL >= 5.7
- Composer
- npm/yarn

## 🛠 Installation

### 1. Clone the Repository
```bash
git clone <repository-url>
cd erudite-learner
```

### 2. Backend Setup

```bash
# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env
DB_DATABASE=erudite_learner
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Run migrations and seeders
php artisan migrate
php artisan db:seed

# Create database schema (optional - migrations will handle this)
mysql -u your_username -p erudite_learner < database/erudite_learner_schema.sql

# Start Laravel development server
php artisan serve
```

### 3. Frontend Setup

```bash
# Navigate to frontend directory
cd frontend

# Install Node.js dependencies
npm install

# Create environment file
echo "REACT_APP_API_URL=http://localhost:8000/api" > .env

# Start React development server
npm start
```

### 4. Access the Application

- **Frontend**: http://localhost:3000
- **Backend API**: http://localhost:8000/api
- **Laravel Admin**: http://localhost:8000

## 🏗 Architecture

### Database Schema

The system uses a comprehensive MySQL database with the following main entities:

- **Users**: Multi-role user management
- **Organizations**: Multi-tenant support
- **Courses**: Course content and metadata
- **Modules**: Individual course lessons
- **Enrollments**: User-course relationships
- **Assessments**: Quizzes and evaluations
- **Certificates**: Completion certificates
- **Analytics**: Learning analytics and insights

### API Structure

The RESTful API is organized into logical groups:

- `/api/auth` - Authentication endpoints
- `/api/courses` - Course management
- `/api/enrollments` - Enrollment management
- `/api/assessments` - Assessment system
- `/api/analytics` - Analytics and reporting
- `/api/organizations` - Organization management
- `/api/admin` - Administrative functions

### Frontend Architecture

The React frontend follows a component-based architecture:

- **Components**: Reusable UI components
- **Pages**: Route-level components
- **Services**: API communication layer
- **Contexts**: State management
- **Types**: TypeScript type definitions

## 📱 User Roles

### Admin
- System-wide administration
- User management
- Analytics and reporting
- System configuration

### Instructor
- Create and manage courses
- Assess student progress
- Generate reports
- Manage assessments

### Learner
- Enroll in courses
- Track progress
- Take assessments
- Earn certificates

### Organization Admin
- Manage organization members
- Organization-specific courses
- Team analytics
- Resource allocation

## 🤖 AI Features

### Course Generation
- AI-powered course creation from prompts
- Automatic content generation
- Learning objective creation
- Assessment generation

### Learning Insights
- Personalized recommendations
- Progress predictions
- Learning path optimization
- Engagement analytics

### Content Enhancement
- Automatic content improvement
- Accessibility enhancements
- Multi-language support
- SEO optimization

## 🔐 Security Features

- JWT-based authentication
- Role-based access control
- API rate limiting
- Input validation and sanitization
- SQL injection protection
- XSS protection
- CSRF protection

## 📊 Analytics & Reporting

### Learning Analytics
- Course completion rates
- Progress tracking
- Engagement metrics
- Performance analytics

### Business Intelligence
- Revenue tracking
- User acquisition
- Course popularity
- Retention analysis

### Custom Reports
- Exportable reports
- Real-time dashboards
- Custom metrics
- Data visualization

## 🚀 Deployment

### Production Deployment

1. **Backend Deployment**:
   ```bash
   # Optimize for production
   composer install --optimize-autoloader --no-dev
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

2. **Frontend Deployment**:
   ```bash
   # Build for production
   npm run build
   ```

3. **Environment Configuration**:
   - Set `APP_ENV=production`
   - Configure production database
   - Set up SSL certificates
   - Configure caching

### Docker Deployment

```dockerfile
# Dockerfile example
FROM node:16-alpine as frontend
WORKDIR /app/frontend
COPY frontend/package*.json ./
RUN npm ci --only=production
COPY frontend/ .
RUN npm run build

FROM php:8-fpm as backend
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader
COPY --from=frontend /app/frontend/build ./public/build
```

## 🧪 Testing

### Backend Tests
```bash
# Run PHPUnit tests
php artisan test

# Run specific test
php artisan test --filter CourseTest
```

### Frontend Tests
```bash
# Run Jest tests
npm test

# Run tests with coverage
npm test -- --coverage
```

## 📝 API Documentation

### Authentication Endpoints

#### POST /api/auth/login
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

#### POST /api/auth/register
```json
{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "learner"
}
```

### Course Endpoints

#### GET /api/courses
Query Parameters:
- `page`: Page number
- `limit`: Results per page
- `category`: Filter by category
- `difficulty`: Filter by difficulty level
- `search`: Search term

#### POST /api/courses
```json
{
  "title": "Introduction to React",
  "description": "Learn React from scratch",
  "difficulty_level": "beginner",
  "duration_minutes": 120,
  "price": 49.99,
  "category_id": 1
}
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:

- 📧 Email: support@erudite.com
- 📖 Documentation: [docs.erudite.com](https://docs.erudite.com)
- 💬 Community: [community.erudite.com](https://community.erudite.com)

## 🗺 Roadmap

### Upcoming Features
- [ ] Mobile app (iOS/Android)
- [ ] Advanced AI tutoring
- [ ] Virtual classroom integration
- [ ] Blockchain certificates
- [ ] Advanced analytics dashboard
- [ ] Multi-language support
- [ ] Integration with popular LMS systems

### Version History
- **v1.0.0** - Initial release with core features
- **v1.1.0** - AI-powered course creation
- **v1.2.0** - Advanced analytics
- **v2.0.0** - Multi-tenant architecture

## 🙏 Acknowledgments

- Inspired by modern learning platforms like Coursera, Udemy, and CYPHER Learning
- Built with open-source technologies
- Community contributors and beta testers

---

**ERUDITE Learner** - Empowering education through technology 🚀
