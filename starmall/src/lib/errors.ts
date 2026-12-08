export class AppError extends Error {
  status: number;
  code: string;
  fields?: Record<string, string>;
  constructor(message: string, status: number, code: string, fields?: Record<string, string>) {
    super(message);
    this.status = status;
    this.code = code;
    this.fields = fields;
  }
}
export class ForbiddenError extends AppError {
  constructor(message = "Accès refusé") {
    super(message, 403, "forbidden");
  }
}
export class UnauthorizedError extends AppError {
  constructor(message = "Authentification requise") {
    super(message, 401, "unauthorized");
  }
}
export class NotFoundError extends AppError {
  constructor(message = "Introuvable") {
    super(message, 404, "not_found");
  }
}
export class ValidationError extends AppError {
  constructor(message: string, fields?: Record<string, string>) {
    super(message, 422, "validation_error", fields);
  }
}
