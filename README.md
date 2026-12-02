# Symfony DDD E-commerce Platform

> **Work in progress**

A production-oriented e-commerce modular monolith built with Symfony 8, Doctrine ORM, and PostgreSQL. The application is structured around business domains and follows Domain-Driven Design (DDD) and Clean Architecture principles, with Twig for the storefront and EasyAdmin for back-office operations.

The planned integration roadmap includes a GraphQL API and asynchronous processing with Symfony Messenger and RabbitMQ. These capabilities are planned and are not yet available.

## About the project

This project demonstrates how to build a domain-oriented e-commerce application with explicit business boundaries, application use cases, and infrastructure adapters. Its goal is to provide a technically substantial example of a production-oriented Symfony modular monolith rather than a collection of basic CRUD features.

The storefront is assembled from existing frontend markup and styles, which are being adapted into Twig templates and connected to application data and use cases.

When the project is finished, I plan to provide a database dump and a `docker-compose` file to make local setup straightforward.

## Admin

After configuring the database and applying migrations, create the first administrator:

```bash
php bin/console app:create-admin-user
```
