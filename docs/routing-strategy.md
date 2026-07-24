# Routing Strategy

## Current

Priority routing selects the eligible account with the lowest numeric priority.

Round-robin routing cycles through eligible accounts per model.

## Account Eligibility

An account is excluded when it is disabled, unavailable, expired, in cooldown, or fails provider health checks.

## Planned

Weighted, least recently used, and fallback strategies are **Planned** and **Not implemented**. These strategies will use the same `RoutingContext` and return a typed `RoutingDecision`.
