@echo off
REM ============================================================
REM AbrirBalcao.bat (versao FINAL - caminho real confirmado)
REM --------------------------------------------------------------
REM O projeto do Cesar tem essa estrutura real:
REM   C:\xampp\htdocs\esfiharia\assets\php\index.php
REM   C:\xampp\htdocs\esfiharia\assets\php\config\database.php
REM   C:\xampp\htdocs\esfiharia\assets\php\includes\pontos.php
REM
REM Por isso o balcao_pontuar.php tambem precisa estar dentro de
REM assets\php\ (junto dos outros arquivos .php do projeto).
REM ============================================================

SET CAMINHO_PROJETO=esfiharia/assets/php

start chrome --kiosk --app=http://localhost/%CAMINHO_PROJETO%/balcao_pontuar.php
