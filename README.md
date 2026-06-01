# AES Encryption & CSRF Protection API

A PHP REST API project demonstrating:

## Features

- AES-256-CBC Encryption
- AES-256-CBC Decryption
- CSRF Token Generation
- CSRF Token Validation
- REST API Architecture
- MVC Pattern
- JSON Responses
- Middleware Support

## Technologies

- PHP
- MySQL
- AES-256-CBC
- CSRF Security
- REST API

## Project Flow

1. Generate CSRF Token
2. Client sends token with request
3. Middleware validates token
4. Data is encrypted using AES-256-CBC
5. Data is decrypted when required

## Setup

1. Clone repository
2. Create `.env` file
3. Import database
4. Start Apache/MySQL
5. Run project

## Security Features

- CSRF Protection
- AES Encryption
- Environment Variable Configuration
