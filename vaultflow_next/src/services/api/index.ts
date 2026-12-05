// Shared API Client (ONLY shared element per Protocol V7)
export { apiClient } from "./apiClient";
export { API_BASE_URL } from "./config";

// NOTE: Endpoints and DTOs should be defined inside each feature's:
// - infrastructure/api.ts (endpoints)
// - domain/types.ts (DTOs)
