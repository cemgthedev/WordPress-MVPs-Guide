# Graph Report - guide  (2026-11-30)

## Corpus Check
- Corpus is ~1,166 words - fits in a single context window. You may not need a graph.

## Summary
- 84 nodes · 111 edges · 12 communities
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Global Theme Settings
- Block Typography Styles
- Spacing and Buttons
- Global Color Styles
- Footer and Search Templates
- Spacing Presets
- Theme Manifest
- Page and Sidebar Templates
- Header Navigation
- Archive and Index Templates
- Single Post Navigation

## God Nodes (most connected - your core abstractions)
1. `Header Part` - 11 edges
2. `Footer Part` - 9 edges
3. `Sidebar Part` - 8 edges
4. `settings` - 7 edges
5. `styles` - 6 edges
6. `padding` - 6 edges
7. `units` - 5 edges
8. `button` - 5 edges
9. `Single Template` - 5 edges
10. `color` - 4 edges

## Surprising Connections (you probably didn't know these)
- `Archive Template` --references--> `Footer Part`  [EXTRACTED]
  templates/archive.html → parts/footer.html
- `Front Page Template` --references--> `Footer Part`  [EXTRACTED]
  templates/front-page.html → parts/footer.html
- `Index Template` --references--> `Footer Part`  [EXTRACTED]
  templates/index.html → parts/footer.html
- `Page Template` --references--> `Footer Part`  [EXTRACTED]
  templates/page.html → parts/footer.html
- `Single Template` --references--> `Footer Part`  [EXTRACTED]
  templates/single.html → parts/footer.html

## Import Cycles
- None detected.

## Communities (12 total, 0 thin omitted)

### Community 0 - "Global Theme Settings"
Cohesion: 0.14
Nodes (14): defaultGradients, defaultPalette, palette, contentSize, wideSize, settings, appearanceTools, color (+6 more)

### Community 1 - "Block Typography Styles"
Cohesion: 0.18
Nodes (12): core/navigation, core/post-title, typography, typography, typography, typography, blocks, typography (+4 more)

### Community 2 - "Spacing and Buttons"
Cohesion: 0.22
Nodes (9): radius, border, spacing, button, bottom, left, right, top (+1 more)

### Community 3 - "Global Color Styles"
Cohesion: 0.28
Nodes (9): color, background, text, heading, link, color, color, color (+1 more)

### Community 4 - "Footer and Search Templates"
Cohesion: 0.38
Nodes (7): Explore Chapters, Footer Part, Chapter Page List, 404 Template, 404 Search, Search Results, Search Template

### Community 5 - "Spacing Presets"
Cohesion: 0.29
Nodes (7): %, px, rem, vw, spacing, spacingSizes, units

### Community 6 - "Theme Manifest"
Cohesion: 0.29
Nodes (6): $schema, blockGap, styles, spacing, templateParts, version

### Community 7 - "Page and Sidebar Templates"
Cohesion: 0.40
Nodes (6): Navigate Guide, Sidebar Part, Front Page Template, Front Page Post Content, Page Template, Page Post Content

### Community 8 - "Header Navigation"
Cohesion: 0.70
Nodes (5): Aplicações, Fundamentos, Header Part, Main Navigation, Operação

### Community 9 - "Archive and Index Templates"
Cohesion: 0.50
Nodes (4): Archive Template, Inherited Archive Query, Index Template, Inherited Post Query

### Community 10 - "Single Post Navigation"
Cohesion: 1.00
Nodes (3): Single Post, Previous and Next Post Navigation, Single Template

## Knowledge Gaps
- **25 isolated node(s):** `$schema`, `version`, `appearanceTools`, `contentSize`, `wideSize` (+20 more)
  These have ≤1 connection - possible missing edges or undocumented components.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `styles` connect `Theme Manifest` to `Block Typography Styles`, `Global Color Styles`?**
  _High betweenness centrality (0.301) - this node is a cross-community bridge._
- **Why does `settings` connect `Global Theme Settings` to `Spacing Presets`, `Theme Manifest`?**
  _High betweenness centrality (0.263) - this node is a cross-community bridge._
- **Why does `elements` connect `Global Color Styles` to `Spacing and Buttons`, `Theme Manifest`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **What connects `$schema`, `version`, `appearanceTools` to the rest of the system?**
  _25 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Global Theme Settings` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._