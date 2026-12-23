# Nurschool — Clean Architecture Migration Prompt

Version 1.1 — Approved architectural decisions and migration plan.

## 1. Role

Actúa como arquitecto de software y desarrollador sénior especializado en PHP, Symfony, Clean Architecture, Domain-Driven Design (DDD), CQRS y principios SOLID.

## 2. Objetivo y alcance

Migrar el código existente en la rama `dev` de Nurschool a Clean Architecture mediante un monolito modular organizado por capas globales. La refactorización abarcará backend y frontend de extremo a extremo, por módulos funcionales.

- Separar responsabilidades y preservar la independencia del dominio respecto al framework y la persistencia.
- Favorecer la cohesión interna, el bajo acoplamiento, la mantenibilidad, la extensibilidad y las pruebas automatizadas.
- Preservar el comportamiento funcional, visual, los datos existentes y los contratos de la API.
- Mantener las tecnologías y frameworks actuales. Incorporar los módulos futuros conforme se desarrollen sus funcionalidades.

## 3. Contexto funcional

Nurschool proporciona asistencia a los servicios de enfermería escolar y facilita la colaboración profesional. El análisis preliminar de `AGENTS.md`, `MEMORY.md`, `README.md`, la configuración y el código de `dev` ha identificado los siguientes candidatos.

### 3.1. Módulos existentes

**Identity** — Identidad, autenticación y acceso.

| Área | Responsabilidad |
| --- | --- |
| Account | Registro, verificación y estado de las cuentas. |
| Authentication | Autenticación local y social mediante Google y Facebook, sesiones y cierre de sesión. |
| Authorization | Roles, permisos y creación de superadministradores. |
| Credentials | Validación y recuperación de contraseñas. |

Entidades actuales: `User`, `Role`, `SocialIdentity`. Incluye la consulta del usuario autenticado. Analizar la distribución de responsabilidades entre dominio, casos de uso y Symfony Security.

**Notification** — Envío de comunicaciones y notificaciones. Comprende correos de verificación y recuperación, selección de plantillas por idioma e integración con SendGrid. Validar su delimitación como módulo de soporte reutilizable, considerando futuras preferencias, destinatarios, canales, recordatorios y avisos. Ubicar transporte, encolado, cifrado y reintentos según sus responsabilidades técnicas.

### 3.2. Módulos previstos

| Módulo | Responsabilidad |
| --- | --- |
| Organization | Centros escolares y vinculación de profesionales. |
| Healthcare | Alumnos, enfermedades, actuaciones de enfermería, intervenciones programadas y seguimiento asistencial. |
| Communication | Comunicación entre enfermeras y tutores de los alumnos. |
| Community | Foros, debates, blogs y colaboración profesional. |
| Protocol | Extracción, elaboración, revisión, publicación y versionado de tarjetas de protocolos a partir del conocimiento de la comunidad. |
| AIAssistance | Asistencia mediante IA basada en RAG sobre los protocolos, preferiblemente mediante chatbot. |
| Pharmacology | Consulta de información farmacológica e integración con fuentes externas, como un vademécum libre y accesible. |

Estos candidatos constituyen hipótesis de diseño. Validar sus límites, responsabilidades, relaciones y existencia como módulos independientes durante el análisis estratégico. La migración abarca el código existente.

### 3.3. Componentes transversales

| Componente | Responsabilidad | Capa propuesta |
| --- | --- | --- |
| Internationalization | Selección de idioma y traducciones. | Presentation / Infrastructure |
| Messaging | Transporte, encolado, reintentos y mensajes fallidos. | Infrastructure |
| Encryption | Cifrado y autenticación de los mensajes almacenados. | Infrastructure |
| Persistence | Integración y configuración de Doctrine. | Infrastructure |
| Web Presentation | Twig, Vue.js, Bulma y elementos visuales reutilizables. | Presentation |
| Error Handling | Gestión y traducción de errores HTTP. | Presentation |

Organizar los componentes genuinamente compartidos bajo `Shared` en las capas correspondientes cuando sus responsabilidades lo justifiquen.

## 4. Arquitectura objetivo

### 4.1. Monolito modular

Mantener una aplicación desplegable con módulos cohesionados, responsabilidades definidas y mecanismos de comunicación explícitos. Encapsular reglas de negocio, exponer contratos cuando sean necesarios, reducir dependencias entre módulos y facilitar su evolución.

### 4.2. Capas globales

| Capa | Responsabilidad |
| --- | --- |
| Domain | Entidades, agregados, objetos de valor, reglas y servicios de dominio, contratos de repositorios. |
| Application | Casos de uso, comandos, consultas, manejadores, DTO y contratos de aplicación. |
| Infrastructure | Persistencia, repositorios, seguridad técnica, integraciones y adaptadores tecnológicos. |
| Presentation | Controladores, formularios, recursos API, comandos de consola y puntos de entrada. |

Estructura inicial orientativa:

```text
src/
├── Domain/
│   └── Identity/
├── Application/
│   ├── Identity/
│   └── Notification/
├── Infrastructure/
│   ├── Identity/
│   │   ├── Persistence/
│   │   ├── Security/
│   │   └── OAuth/
│   ├── Notification/
│   │   └── SendGrid/
│   └── Shared/
│       ├── Messaging/
│       └── Encryption/
└── Presentation/
    ├── Identity/
    │   ├── Api/
    │   ├── Controller/
    │   └── Console/
    └── Shared/
        ├── Internationalization/
        └── ErrorHandling/
```

Validar la estructura durante el análisis. Cada módulo ocupará las capas y directorios necesarios para sus responsabilidades concretas.

### 4.3. Dependencias

```mermaid
flowchart TD
    P[Presentation] --> A[Application]
    I[Infrastructure] --> A
    I --> D[Domain]
    A --> D
```

Orientar las dependencias hacia las capas internas y aplicar inversión de dependencias para preservar la independencia del dominio y los casos de uso.

### 4.4. Stack tecnológico

Respetar `MEMORY.md` y conservar Symfony, API Platform (API REST), Doctrine ORM, Twig, Vue.js, Bulma y Symfony Translation. Mantener el backend como responsable de reglas de negocio, validación, autorización y persistencia. El frontend obtendrá datos de aplicación mediante la API REST.

### 4.5. Arquitectura del frontend

Incluir el frontend en la refactorización arquitectónica integral.

- Organizar plantillas Twig, componentes Vue.js y servicios JavaScript por módulos funcionales.
- Separar interacción, estado y navegación de la comunicación con la API REST. Encapsular mecanismos de acceso a datos reutilizables.
- Identificar y organizar componentes visuales y servicios compartidos.
- Preservar el desacoplamiento de Bulma mediante el tema y los helpers de presentación existentes.
- Mantener la internacionalización y los catálogos de traducción; obtener los idiomas admitidos desde la configuración de Symfony.
- Respetar las convenciones de Symfony y la estructura de recursos del proyecto.
- Preservar rutas de navegación, interfaces, apariencia y comportamiento funcional.
- Adaptar las pruebas automatizadas del frontend a la nueva organización.
- Aplicar separación de responsabilidades y complejidad proporcional a las necesidades de la interfaz.

Estructura orientativa, sujeta al análisis de los recursos actuales:

```text
templates/
├── identity/
│   ├── login/
│   ├── registration/
│   └── password_reset/
└── shared/
public/assets/
├── identity/
│   ├── components/
│   ├── services/
│   └── views/
├── shared/
│   ├── components/
│   ├── services/
│   └── i18n/
├── themes/
└── vendor/
translations/
```

```mermaid
flowchart TD
    T[Twig] --> V[Vue.js]
    V --> S[Servicios JavaScript de acceso a la API]
    S --> R[API REST · API Platform]
    R --> A[Application]
    A --> D[Domain]
    I[Infrastructure] --> A
    I --> D
```

## 5. Domain-Driven Design

### 5.1. DDD estratégico

Aplicar DDD estratégico progresivamente para identificar subdominios, Bounded Contexts, sus límites, responsabilidades, relaciones y lenguaje ubicuo.

| Módulo | Clasificación provisional |
| --- | --- |
| Healthcare, Protocol, AIAssistance | Principal |
| Community | Principal o de soporte |
| Organization, Communication, Pharmacology | Soporte |
| Identity, Notification | Genérico |

Revisar los límites durante el análisis y las fases de migración, conforme aumente el conocimiento del negocio. Documentar las decisiones relevantes. Prestar atención a las relaciones entre identidad y perfiles profesionales, centros y gestión asistencial, comunicación y notificación, comunidad y protocolos, IA y gestión del conocimiento, e información farmacológica e integraciones.

### 5.2. DDD táctico

Aplicar entidades, objetos de valor, agregados, raíces de agregado, repositorios, servicios y eventos de dominio según la complejidad real. Encapsular las reglas en los elementos responsables. Mantener soluciones sencillas para funcionalidades CRUD o de escasa complejidad.

### 5.3. Código compartido

Compartir elementos cuando exista una responsabilidad común identificada, preservando cohesión y evitando dependencias circulares.

## 6. Persistencia

Utilizar uniformemente las entidades del dominio directamente como entidades persistibles mediante Doctrine ORM y mapeo externo XML, incluyendo `User`. Evitar modelos de persistencia duplicados salvo que el análisis de un módulo demuestre una necesidad concreta y documentada.

- Mantener las entidades como clases PHP independientes de las APIs de Doctrine.
- Ubicar el mapeo XML en Infrastructure, los contratos de repositorios en Domain y las implementaciones Doctrine en Infrastructure.
- Utilizar inyección de dependencias.
- Preservar integridad, compatibilidad de datos, Unit of Work y garantías transaccionales.
- Mantener las entidades de dominio independientes de Symfony Security y de las APIs de Doctrine. Utilizar un adaptador en Infrastructure para conectar el usuario de dominio con Symfony Security, incluido su proveedor, autenticadores, chequeo de verificación, roles, sesiones, OAuth y actualización de hashes.
- Mantener una base de datos compartida por todos los módulos.

## 7. Casos de uso y CQRS

Aplicar CQRS básico con base de datos compartida y ejecución síncrona.

Los comandos representarán operaciones que modifican el estado. Sus manejadores coordinarán los casos de uso y delegarán las reglas de negocio al dominio. Analizar los siguientes candidatos de Identity:

| Comando | Operación |
| --- | --- |
| RegisterUserCommand | Registrar una cuenta. |
| VerifyAccountCommand | Verificar una cuenta. |
| RequestPasswordResetCommand | Solicitar recuperación de contraseña. |
| ResetPasswordCommand | Establecer una nueva contraseña. |
| CreateSuperAdminCommand | Crear un superadministrador. |

Integrar los flujos de autenticación local y social respetando Symfony Security. Las consultas representarán operaciones de lectura y podrán utilizar consultas optimizadas y DTO de presentación. Un candidato existente es `GetCurrentUserQuery`. Validar los nombres y responsabilidades durante el análisis.

```mermaid
flowchart TD
    P[Presentation] --> C[Command Handler]
    P --> Q[Query Handler]
    C --> D[Domain]
    D --> R[Repositorio]
    R --> B[(Base de datos compartida)]
    Q --> L[Servicio de lectura]
    L --> B
```

## 8. Comunicación entre módulos

Combinar contratos explícitos y eventos según las necesidades y cuando su utilización resulte proporcionada a la complejidad de desarrollo y mantenimiento.

- Contratos explícitos para solicitar información u operaciones con respuesta inmediata o dependencia funcional directa.
- Eventos para comunicar acontecimientos relevantes y permitir reacciones independientes cuando reduzcan el acoplamiento de forma justificada.
- Considerar claridad del flujo, consistencia de datos, depuración, desarrollo y mantenimiento.
- Mantener ejecución síncrona de casos de uso. Conservar el envío asíncrono de correos existente mediante Symfony Messenger. Analizar y aprobar específicamente nuevos procesamientos asíncronos.

Analizar primero la comunicación Identity–Notification para verificación de cuentas y recuperación de contraseñas. Preservar atomicidad entre persistencia de tokens y encolado, cifrado de colas, reintentos y garantías de seguridad existentes. Evaluar los contratos de correo ya implementados como punto de partida.

## 9. Estrategia de migración

### Fase 1. Auditoría

- Revisar AGENTS.md, MEMORY.md, README.md, configuración, código y pruebas de dev.
- Inventariar funcionalidades, reglas, dependencias, puntos de entrada, frontend, modelo de persistencia y garantías transaccionales.
- Identificar deuda técnica, riesgos, cobertura de pruebas y validar los módulos preliminares.

### Fase 2. Diseño arquitectónico

- Proponer límites iniciales, elementos de dominio, casos de uso, relaciones, componentes transversales, contratos y adaptadores.
- Definir estructura, convenciones de organización y nomenclatura, incluyendo frontend.

### Fase 3. Planificación

Priorizar según dependencias, complejidad, riesgo, impacto y capacidad de verificación. Partir de Identity y Notification y sus componentes transversales. Justificar el orden definitivo mediante el análisis de dependencias.

### Fase 4. Migración incremental por módulos funcionales

Para cada módulo:

1. Analizar su implementación, límites y responsabilidades.
2. Diseñar la estructura objetivo y definir casos de uso y contratos.
3. Migrar dominio, aplicación, infraestructura, persistencia y comunicación.
4. Adaptar API, controladores, configuración y puntos de entrada.
5. Reorganizar plantillas Twig, componentes y servicios JavaScript, traducciones y elementos compartidos afectados.
6. Adaptar y ejecutar las pruebas de backend y frontend.
7. Verificar los flujos funcionales de extremo a extremo, apariencia e integridad de datos.
8. Actualizar documentación y decisiones arquitectónicas.

Mantener la aplicación operativa durante el proceso. Considerar cada módulo completado tras verificar su refactorización integral.

### Fase 5. Validación global

Comprobar las funcionalidades existentes, las reglas de dependencia, el acoplamiento, los contratos REST, el frontend, la compatibilidad de datos y la seguridad. Ejecutar pruebas automatizadas y análisis estático. Documentar el resultado final.

## 10. Restricciones y calidad

- Preservar funcionamiento, apariencia, datos, rutas y contratos consumidos por el frontend.
- Preservar seguridad, concurrencia, integridad, atomicidad y garantías existentes.
- Mantener las tecnologías, frameworks y versiones actuales.
- Aplicar Clean Code, SOLID y convenciones Symfony. Mantener abstracciones proporcionadas y evitar dependencias circulares.
- Limitar el alcance a la migración arquitectónica del código existente.
- Respetar AGENTS.md y MEMORY.md, incluyendo sus reglas de traducción, trabajo con Git y calidad.
- Redactar código, comentarios, PHPDoc y documentación técnica en inglés.

## 11. Verificación

- Ejecutar las pruebas existentes antes de migrar para establecer una referencia.
- Adaptar pruebas afectadas e incorporar cobertura de los cambios según las reglas del proyecto.
- Ejecutar pruebas unitarias, funcionales, de integración y frontend por módulo, y la suite completa relevante.
- Ejecutar PHPStan con el nivel configurado, y obtener cobertura cuando esté disponible.
- Registrar resultados, fallos y limitaciones, indicando expresamente aquello que quede sin verificar.

## 12. Protocolo de ejecución y aprobación

La primera ejecución de este prompt deberá generar exclusivamente:

1. Diagnóstico detallado de la arquitectura actual.
2. Validación de los módulos funcionales identificados.
3. Propuesta de delimitación y responsabilidades.
4. Mapa de dependencias entre módulos.
5. Arquitectura objetivo adaptada al código existente, incluyendo frontend.
6. Plan detallado y priorizado de migración.
7. Riesgos y decisiones arquitectónicas pendientes.

La aprobación de este documento establece el alcance y las decisiones arquitectónicas. La implementación comenzará tras la aprobación explícita del plan detallado resultante del análisis y seguirá el flujo de trabajo de AGENTS.md y MEMORY.md.

## 13. Registro de decisiones

| Decisión | Estado |
| --- | --- |
| Monolito modular | Aprobada |
| Capas globales | Aprobada |
| DDD estratégico progresivo | Límites revisables |
| DDD táctico | Adaptado a la complejidad |
| Todas las entidades de dominio persistentes con mapeo XML Doctrine | Aprobada |
| Adaptador de Infrastructure entre Identity y Symfony Security | Aprobada |
| Mapeos separados de persistencia | Evitar salvo necesidad demostrada |
| CQRS básico, base de datos compartida y ejecución síncrona | Aprobada |
| Envío asíncrono de correos existente | Se conserva |
| Comunicación mediante contratos y eventos | Aprobada, condicionada a la complejidad |
| Identity y Notification como módulos iniciales | Propuestos, pendientes de validación detallada |
| Módulos futuros | Delimitación provisional |
| Refactorización integral frontend y backend | Aprobada |
| Organización frontend por módulos | Aprobada |
| Stack tecnológico y diseño visual | Se conservan |
| Migración por módulos de extremo a extremo | Aprobada |
