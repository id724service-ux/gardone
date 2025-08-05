/**
 * Simplified Winwheel.js for WordPress Plugin
 * Based on the original Winwheel.js library
 */

class Winwheel {
    constructor(options) {
        // Default options
        this.numSegments = options.numSegments || 12;
        this.centerX = options.centerX || 200;
        this.centerY = options.centerY || 200;
        this.outerRadius = options.outerRadius || 180;
        this.innerRadius = options.innerRadius || 0;
        this.textFontSize = options.textFontSize || 14;
        this.textFontFamily = options.textFontFamily || 'Arial';
        this.textFillStyle = options.textFillStyle || '#000000';
        this.segments = options.segments || [];
        this.rotationAngle = options.rotationAngle || 0;
        this.responsive = options.responsive || false;
        
        // Canvas setup
        this.canvasId = options.canvasId || 'canvas';
        this.canvas = document.getElementById(this.canvasId);
        this.ctx = this.canvas.getContext('2d');
        
        // Animation properties
        this.animation = options.animation || {};
        this.isSpinning = false;
        this.currentRotation = 0;
        
        // Initialize
        this.init();
    }
    
    init() {
        // Calculate segment angles
        this.calculateSegmentAngles();
        
        // Draw the wheel
        this.draw();
        
        // Setup responsive if enabled
        if (this.responsive) {
            this.setupResponsive();
        }
    }
    
    calculateSegmentAngles() {
        const anglePerSegment = 360 / this.numSegments;
        
        for (let i = 0; i < this.segments.length; i++) {
            this.segments[i].startAngle = i * anglePerSegment;
            this.segments[i].endAngle = (i + 1) * anglePerSegment;
        }
    }
    
    draw() {
        // Clear canvas
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        
        // Save context
        this.ctx.save();
        
        // Translate to center and rotate
        this.ctx.translate(this.centerX, this.centerY);
        this.ctx.rotate(this.degreesToRadians(this.currentRotation));
        
        // Draw segments
        for (let i = 0; i < this.segments.length; i++) {
            this.drawSegment(this.segments[i]);
        }
        
        // Restore context
        this.ctx.restore();
        
        // Draw center circle
        this.drawCenterCircle();
    }
    
    drawSegment(segment) {
        const startAngle = this.degreesToRadians(segment.startAngle);
        const endAngle = this.degreesToRadians(segment.endAngle);
        const midAngle = startAngle + (endAngle - startAngle) / 2;
        
        // Draw segment
        this.ctx.beginPath();
        this.ctx.moveTo(0, 0);
        this.ctx.arc(0, 0, this.outerRadius, startAngle, endAngle);
        this.ctx.closePath();
        
        // Fill segment
        this.ctx.fillStyle = segment.fillStyle || '#CCCCCC';
        this.ctx.fill();
        
        // Draw border
        this.ctx.strokeStyle = '#FFFFFF';
        this.ctx.lineWidth = 2;
        this.ctx.stroke();
        
        // Draw text
        if (segment.text) {
            this.drawSegmentText(segment, midAngle);
        }
    }
    
    drawSegmentText(segment, angle) {
        this.ctx.save();
        
        // Position text
        const textRadius = this.outerRadius * 0.7;
        const x = Math.cos(angle) * textRadius;
        const y = Math.sin(angle) * textRadius;
        
        this.ctx.translate(x, y);
        this.ctx.rotate(angle + Math.PI / 2);
        
        // Set text properties
        this.ctx.fillStyle = segment.textFillStyle || this.textFillStyle;
        this.ctx.font = `${segment.textFontSize || this.textFontSize}px ${this.textFontFamily}`;
        this.ctx.textAlign = 'center';
        this.ctx.textBaseline = 'middle';
        
        // Draw text
        this.ctx.fillText(segment.text, 0, 0);
        
        this.ctx.restore();
    }
    
    drawCenterCircle() {
        this.ctx.beginPath();
        this.ctx.arc(this.centerX, this.centerY, 20, 0, 2 * Math.PI);
        this.ctx.fillStyle = '#333333';
        this.ctx.fill();
        this.ctx.strokeStyle = '#FFFFFF';
        this.ctx.lineWidth = 3;
        this.ctx.stroke();
    }
    
    startSpin() {
        if (this.isSpinning) return false;
        
        this.isSpinning = true;
        
        // Calculate random stop angle
        const spins = this.animation.spins || 5;
        const randomAngle = Math.random() * 360;
        const totalRotation = (spins * 360) + randomAngle;
        
        // Start animation
        this.animateSpin(totalRotation);
        
        return true;
    }
    
    animateSpin(targetRotation) {
        const duration = (this.animation.duration || 3) * 1000; // Convert to milliseconds
        const startTime = Date.now();
        const startRotation = this.currentRotation;
        
        const animate = () => {
            const elapsed = Date.now() - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function (ease out)
            const easeProgress = 1 - Math.pow(1 - progress, 3);
            
            this.currentRotation = startRotation + (targetRotation * easeProgress);
            this.draw();
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                this.isSpinning = false;
                this.onSpinComplete();
            }
        };
        
        animate();
    }
    
    onSpinComplete() {
        // Get winning segment
        const winningSegment = this.getIndicatedSegment();
        
        // Call callback if provided
        if (this.animation.callbackFinished) {
            this.animation.callbackFinished(winningSegment);
        }
    }
    
    getIndicatedSegment() {
        // The pointer is at the top (0 degrees), so we need to find which segment is at that position
        let adjustedAngle = (360 - (this.currentRotation % 360)) % 360;
        
        for (let i = 0; i < this.segments.length; i++) {
            if (adjustedAngle >= this.segments[i].startAngle && adjustedAngle < this.segments[i].endAngle) {
                return this.segments[i];
            }
        }
        
        return this.segments[0]; // Fallback
    }
    
    stopAt(segmentNumber) {
        if (segmentNumber < 1 || segmentNumber > this.numSegments) return false;
        
        const segment = this.segments[segmentNumber - 1];
        const targetAngle = segment.startAngle + ((segment.endAngle - segment.startAngle) / 2);
        const spins = this.animation.spins || 5;
        const totalRotation = (spins * 360) + (360 - targetAngle);
        
        this.animateSpin(totalRotation);
        return true;
    }
    
    setupResponsive() {
        const resizeWheel = () => {
            const container = this.canvas.parentElement;
            const containerWidth = container.clientWidth;
            const scale = Math.min(1, containerWidth / 400);
            
            this.canvas.style.transform = `scale(${scale})`;
            this.canvas.style.transformOrigin = 'center center';
        };
        
        window.addEventListener('resize', resizeWheel);
        resizeWheel();
    }
    
    degreesToRadians(degrees) {
        return degrees * (Math.PI / 180);
    }
    
    // Reset wheel to initial position
    reset() {
        this.currentRotation = 0;
        this.isSpinning = false;
        this.draw();
    }
}