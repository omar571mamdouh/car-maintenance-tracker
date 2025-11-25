# 🚗 Car Maintenance Tracker

A full-featured **Car Maintenance Tracker** system built with **Laravel (API Backend)** and **Angular (Frontend)**.  
Includes **Sanctum Authentication** and **Paymob Payment Integration** for secure login and payment handling.

---

## 📝 Project Description

Car Maintenance Tracker allows you to manage cars and their maintenance operations efficiently. Key features include:

1. **User Authentication**: Secure login and registration using Laravel Sanctum  
2. **Information Page**: General project information and overview  
3. **Dashboard**: Displays cost details, car operations, and maintenance stats per service type  
4. **Cars Page**: View all added cars, add new cars, and edit existing car details  
5. **Service Types Page**: View all available types of car maintenance  
6. **Records Page**: Track all maintenance activities with car info, service type, cost; allows editing, deleting, and adding new records  
7. **Upcoming Maintenance Page**: Displays upcoming maintenance tasks and their scheduled dates  
8. **Profile Page**: Shows user info (name, email) and allows password change  
9. **Notifications**: List of alerts for newly added, edited, or deleted records  
10. **Payment Integration**: Paymob integration to handle payments for maintenance

---

## 📸 Screenshots

### Login / Registration
![Login Page](assets/screenshots/login.png)
![Register Page](assets/screenshots/register.png)
*User authentication using Laravel Sanctum*

### Information Page
![Information Page](assets/screenshots/aboutpage.png)
*General project information*

### Dashboard
![Dashboard](assets/screenshots/dashboard.png)
*Shows costs, car operations, and maintenance details for each service type*

### Cars Page
![Cars Page](assets/screenshots/carspage.png)
*Displays all cars*

### AddCars Page
![Cars Page](assets/screenshots/addcar.png)
*allows adding car information*

### EditCars Page
![Cars Page](assets/screenshots/editcar.png)
*allows editing car information*

### Service Types Page
![Service Types](assets/screenshots/maintenancetype.png)
*Displays all available maintenance types*

### Records Page
![Records Page](assets/screenshots/maintenancerecords.png)
*Shows all maintenance records; add, edit, delete operations available*

### Upcoming Maintenance Page
![Upcoming Maintenance](assets/screenshots/upcomingmaintenance.png)
*Displays scheduled maintenance tasks that are upcoming*

### Profile Page
![Profile](assets/screenshots/profile.png)
*User information and password change functionality*

### Notifications
![Notifications](assets/screenshots/notifications.png)
*Alerts for new, edited, or deleted maintenance records*

---

## ⚙️ Technologies Used

- **Backend**: Laravel, Sanctum, MySQL  
- **Frontend**: Angular, HTML, CSS, Tailwind  
- **Payment**: Paymob Integration  
- **API Communication**: RESTful API

---

##  How to Run the Project ? 

### Backend
```bash
cd backend-folder
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
